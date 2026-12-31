<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin client for the SSLCommerz hosted checkout, which is a two-step
 * dance:
 *
 * 1. createSession() posts the order to the gateway and gets back a
 *    one-time GatewayPageURL. We redirect the member's browser there and
 *    they pay on SSLCommerz's own page - no card data ever touches this
 *    application.
 * 2. The gateway then POSTs the member back to our success/fail/cancel URL.
 *    That POST is NOT trusted: validate() re-asks SSLCommerz, server to
 *    server, whether the transaction really succeeded and for how much.
 *    Skipping that step is the classic way these integrations get robbed.
 *
 * Credentials come from config/services.php (SSLCOMMERZ_* in .env).
 */
class SslCommerzService
{
    private const SANDBOX_BASE = 'https://sandbox.sslcommerz.com';
    private const LIVE_BASE = 'https://securepay.sslcommerz.com';

    /** Statuses the validator returns for a transaction that really was paid. */
    private const VALID_STATUSES = ['VALID', 'VALIDATED'];

    public function isConfigured(): bool
    {
        return filled($this->storeId()) && filled($this->storePassword());
    }

    public function isSandbox(): bool
    {
        return (bool) config('services.sslcommerz.sandbox', true);
    }

    public function currency(): string
    {
        return config('services.sslcommerz.currency', 'BDT');
    }

    /**
     * Opens a checkout session and returns the URL to redirect the member to.
     *
     * @param  array{success: string, fail: string, cancel: string, ipn: string}  $urls
     *
     * @throws PaymentException when the gateway is unconfigured or refuses the session.
     */
    public function createSession(Payment $payment, array $urls): string
    {
        if (! $this->isConfigured()) {
            throw new PaymentException(
                'Online payment is not available yet: the SSLCommerz store ID and password have not been configured. Please contact the library.'
            );
        }

        $user = $payment->user;

        try {
            $response = Http::asForm()
                ->timeout(30)
                ->post($this->baseUrl().'/gwprocess/v4/api.php', [
                    'store_id' => $this->storeId(),
                    'store_passwd' => $this->storePassword(),
                    'total_amount' => number_format((float) $payment->amount, 2, '.', ''),
                    'currency' => $payment->currency,
                    'tran_id' => $payment->transaction_id,

                    'success_url' => $urls['success'],
                    'fail_url' => $urls['fail'],
                    'cancel_url' => $urls['cancel'],
                    'ipn_url' => $urls['ipn'],

                    'product_name' => $payment->description(),
                    'product_category' => 'Library',
                    'product_profile' => 'non-physical-goods',
                    'num_of_item' => 1,

                    // The gateway rejects the session if any customer field
                    // is blank, and members are not required to give us a
                    // phone number or address - hence the placeholders.
                    'cus_name' => $user->name,
                    'cus_email' => $user->email,
                    'cus_phone' => $user->phone ?: '01700000000',
                    'cus_add1' => 'Smart University Library',
                    'cus_city' => 'Dhaka',
                    'cus_postcode' => '1000',
                    'cus_country' => 'Bangladesh',

                    // Nothing is shipped - without this the gateway still
                    // demands a full shipping address block.
                    'shipping_method' => 'NO',
                ]);
        } catch (Throwable $e) {
            Log::error('SSLCommerz session request threw', ['payment' => $payment->id, 'error' => $e->getMessage()]);

            throw new PaymentException('Could not reach the payment gateway. Please check your connection and try again.');
        }

        if ($response->failed()) {
            Log::error('SSLCommerz session request failed', ['payment' => $payment->id, 'status' => $response->status()]);

            throw new PaymentException('The payment gateway returned an error (HTTP '.$response->status().'). Please try again in a moment.');
        }

        $body = $response->json() ?? [];

        if (($body['status'] ?? null) !== 'SUCCESS' || blank($body['GatewayPageURL'] ?? null)) {
            $reason = $body['failedreason'] ?? 'the gateway did not return a checkout page';

            Log::error('SSLCommerz refused the session', ['payment' => $payment->id, 'body' => $body]);

            throw new PaymentException('The payment gateway refused this transaction: '.$reason);
        }

        $payment->update([
            'session_key' => $body['sessionkey'] ?? null,
            'gateway_response' => $body,
        ]);

        return $body['GatewayPageURL'];
    }

    /**
     * Server-to-server confirmation that a transaction really was paid.
     * Returns the validated payload, or null if the gateway says it was
     * not a genuine successful payment for this exact amount.
     */
    public function validatePayment(Payment $payment, string $valId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::timeout(30)
                ->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
                    'val_id' => $valId,
                    'store_id' => $this->storeId(),
                    'store_passwd' => $this->storePassword(),
                    'format' => 'json',
                    'v' => 1,
                ]);
        } catch (Throwable $e) {
            Log::error('SSLCommerz validation threw', ['payment' => $payment->id, 'error' => $e->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            Log::error('SSLCommerz validation failed', ['payment' => $payment->id, 'status' => $response->status()]);

            return null;
        }

        $data = $response->json() ?? [];

        if (! $this->payloadMatchesOrder($payment, $data)) {
            return null;
        }

        return $data;
    }

    /**
     * The three things that must all line up before we hand over the goods:
     * the gateway calls it paid, it is THIS order, and it is for the full
     * amount we asked for. (A tampered callback typically fails the last two.)
     */
    private function payloadMatchesOrder(Payment $payment, array $data): bool
    {
        $status = $data['status'] ?? null;

        if (! in_array($status, self::VALID_STATUSES, true)) {
            Log::warning('SSLCommerz reported a non-valid transaction', [
                'payment' => $payment->id,
                'status' => $status,
            ]);

            return false;
        }

        if (($data['tran_id'] ?? null) !== $payment->transaction_id) {
            Log::warning('SSLCommerz validation is for a different transaction', [
                'payment' => $payment->id,
                'returned_tran_id' => $data['tran_id'] ?? null,
            ]);

            return false;
        }

        // Float comparison with a 1-poisha tolerance: the gateway echoes
        // the amount back as a formatted string.
        $paid = (float) ($data['amount'] ?? 0);
        $expected = (float) $payment->amount;

        if (abs($paid - $expected) > 0.01) {
            Log::warning('SSLCommerz amount does not match the order', [
                'payment' => $payment->id,
                'paid' => $paid,
                'expected' => $expected,
            ]);

            return false;
        }

        if (($data['currency'] ?? $payment->currency) !== $payment->currency) {
            Log::warning('SSLCommerz currency does not match the order', ['payment' => $payment->id]);

            return false;
        }

        return true;
    }

    private function baseUrl(): string
    {
        return $this->isSandbox() ? self::SANDBOX_BASE : self::LIVE_BASE;
    }

    private function storeId(): ?string
    {
        return config('services.sslcommerz.store_id');
    }

    private function storePassword(): ?string
    {
        return config('services.sslcommerz.store_password');
    }
}

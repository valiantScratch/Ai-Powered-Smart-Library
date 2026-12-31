<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Fine;
use App\Models\LostBook;
use App\Models\MembershipTier;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentReceiptNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The single entry point for money in this system.
 *
 * Every purchase follows the same three beats regardless of what is being
 * bought:
 *
 *   1. one of the `for*()` factories opens a `pending` Payment describing
 *      the order (and, for memberships, what to create once it is paid);
 *   2. checkoutUrl() hands the order to SSLCommerz and returns the hosted
 *      checkout page to redirect to;
 *   3. markSuccessful() runs when the gateway confirms the money arrived,
 *      and calls fulfil() - which is the ONLY place a plan is activated, a
 *      fine is cleared, or a lost-book case is closed.
 *
 * Keeping fulfilment here (rather than in the controller) means an IPN
 * callback and a browser callback settle an order identically, and a
 * double callback cannot deliver the goods twice.
 */
class PaymentService
{
    public function __construct(
        private readonly SslCommerzService $gateway,
        private readonly MembershipService $memberships,
        private readonly AuditLogger $auditLogger,
        private readonly Notifier $notifier,
    ) {}

    // ---------------------------------------------------------------
    // Opening an order
    // ---------------------------------------------------------------

    /**
     * A membership subscription. Unlike the other two purposes there is no
     * existing row to point at - the Membership is only created once the
     * money is in, so the chosen plan is parked in `meta`.
     */
    public function forMembership(User $user, MembershipTier $tier, int $months = 12, bool $autoRenew = false): Payment
    {
        return $this->open($user, Payment::PURPOSE_MEMBERSHIP, (float) $tier->price, null, [
            'membership_tier_id' => $tier->id,
            'tier_name' => $tier->name,
            'months' => $months,
            'auto_renew' => $autoRenew,
        ]);
    }

    /** @throws PaymentException if the fine has already been settled. */
    public function forFine(Fine $fine): Payment
    {
        if ($fine->status !== 'unpaid') {
            throw new PaymentException('This fine has already been settled.');
        }

        return $this->open($fine->user, Payment::PURPOSE_FINE, (float) $fine->amount, $fine);
    }

    /** @throws PaymentException if the case is not currently awaiting payment. */
    public function forLostBook(LostBook $lostBook): Payment
    {
        if ($lostBook->status !== 'awaiting_payment') {
            throw new PaymentException('This lost-book case is not awaiting payment.');
        }

        return $this->open($lostBook->user, Payment::PURPOSE_LOST_BOOK, (float) $lostBook->total_payable, $lostBook);
    }

    /**
     * Creates the pending order. Any earlier pending attempt at the same
     * thing is abandoned first: SSLCommerz keys a checkout session to our
     * tran_id, so every attempt needs a fresh reference, and leaving the
     * old rows `pending` would make the payment history unreadable.
     */
    private function open(User $user, string $purpose, float $amount, mixed $payable = null, array $meta = []): Payment
    {
        if ($amount <= 0) {
            throw new PaymentException('There is nothing to pay for this item.');
        }

        return DB::transaction(function () use ($user, $purpose, $amount, $payable, $meta) {
            Payment::where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->where('status', 'pending')
                ->when(
                    $payable,
                    fn ($q) => $q->where('payable_type', $payable->getMorphClass())->where('payable_id', $payable->getKey()),
                    fn ($q) => $q->whereNull('payable_id'),
                )
                ->update(['status' => 'cancelled', 'failure_reason' => 'Superseded by a new payment attempt.']);

            return Payment::create([
                'user_id' => $user->id,
                'purpose' => $purpose,
                'payable_type' => $payable?->getMorphClass(),
                'payable_id' => $payable?->getKey(),
                'amount' => $amount,
                'currency' => $this->gateway->currency(),
                'status' => 'pending',
                'transaction_id' => Payment::newTransactionId(),
                'meta' => $meta,
            ]);
        });
    }

    // ---------------------------------------------------------------
    // Handing over to the gateway
    // ---------------------------------------------------------------

    /** @throws PaymentException when the gateway is unconfigured or refuses the session. */
    public function checkoutUrl(Payment $payment): string
    {
        return $this->gateway->createSession($payment, [
            'success' => route('payments.success'),
            'fail' => route('payments.fail'),
            'cancel' => route('payments.cancel'),
            'ipn' => route('payments.ipn'),
        ]);
    }

    // ---------------------------------------------------------------
    // Settling
    // ---------------------------------------------------------------

    public function findByTransactionId(?string $transactionId): ?Payment
    {
        return $transactionId ? Payment::where('transaction_id', $transactionId)->first() : null;
    }

    /**
     * Verifies the gateway's claim and, if it holds up, settles the order.
     * Safe to call twice (browser callback + IPN race): an already
     * successful payment is returned untouched rather than fulfilled again.
     */
    public function confirm(Payment $payment, ?string $valId): bool
    {
        if ($payment->isSuccessful()) {
            return true;
        }

        if (blank($valId)) {
            $this->markFailed($payment, 'failed', 'The gateway did not return a validation id.');

            return false;
        }

        $validated = $this->gateway->validatePayment($payment, $valId);

        if ($validated === null) {
            $this->markFailed($payment, 'failed', 'The payment could not be verified with the gateway.');

            return false;
        }

        $this->markSuccessful($payment, $valId, $validated);

        return true;
    }

    /** Records the money as received and runs the purpose-specific fulfilment. */
    public function markSuccessful(Payment $payment, string $valId, array $validated): Payment
    {
        $justSettled = false;

        DB::transaction(function () use ($payment, $valId, $validated, &$justSettled) {
            // Re-read under a lock so two simultaneous callbacks can't both
            // pass the "not yet successful" check and fulfil the order twice.
            $locked = Payment::whereKey($payment->getKey())->lockForUpdate()->first();

            if ($locked->isSuccessful()) {
                return;
            }

            $locked->update([
                'status' => 'success',
                'val_id' => $valId,
                'bank_tran_id' => $validated['bank_tran_id'] ?? null,
                'card_type' => $validated['card_type'] ?? null,
                'gateway_response' => $validated,
                'paid_at' => now(),
                'failure_reason' => null,
            ]);

            $this->fulfil($locked);

            $payment->setRawAttributes($locked->getAttributes(), true);

            $justSettled = true;
        });

        // Emailed after the commit, and only by the callback that actually
        // settled the order - so a browser redirect and an IPN arriving for
        // the same payment cannot send the member two receipts.
        if ($justSettled) {
            $this->notifier->send(
                $payment->user,
                new PaymentReceiptNotification($payment),
                'payment_receipt',
                $payment,
                ['amount' => (float) $payment->amount, 'purpose' => $payment->purpose],
            );
        }

        return $payment;
    }

    public function markFailed(Payment $payment, string $status, ?string $reason = null, array $payload = []): Payment
    {
        // Never overwrite a payment that already went through - a late
        // "cancelled" callback must not undo a settled order.
        if ($payment->isSuccessful()) {
            return $payment;
        }

        $payment->update([
            'status' => in_array($status, ['failed', 'cancelled'], true) ? $status : 'failed',
            'failure_reason' => $reason,
            'gateway_response' => $payload ?: $payment->gateway_response,
        ]);

        return $payment;
    }

    /**
     * Hands over the goods. Called exactly once per payment, inside the
     * transaction that marks it successful.
     */
    private function fulfil(Payment $payment): void
    {
        match ($payment->purpose) {
            Payment::PURPOSE_MEMBERSHIP => $this->fulfilMembership($payment),
            Payment::PURPOSE_FINE => $this->fulfilFine($payment),
            Payment::PURPOSE_LOST_BOOK => $this->fulfilLostBook($payment),
            default => Log::warning('Payment with an unknown purpose could not be fulfilled', ['payment' => $payment->id]),
        };

        $this->auditLogger->log(
            'payment.completed',
            $payment,
            "{$payment->description()} paid online: ".number_format((float) $payment->amount, 2)." {$payment->currency} (ref {$payment->transaction_id})."
        );
    }

    private function fulfilMembership(Payment $payment): void
    {
        $tier = MembershipTier::find($payment->meta['membership_tier_id'] ?? null);

        if (! $tier) {
            Log::error('Paid membership refers to a tier that no longer exists', ['payment' => $payment->id]);

            return;
        }

        $this->memberships->assign(
            $payment->user,
            $tier,
            (int) ($payment->meta['months'] ?? 12),
            (bool) ($payment->meta['auto_renew'] ?? false),
        );
    }

    private function fulfilFine(Payment $payment): void
    {
        $payment->payable?->update(['status' => 'paid', 'paid_at' => now()]);
    }

    private function fulfilLostBook(Payment $payment): void
    {
        $payment->payable?->update(['status' => 'resolved', 'resolved_at' => now()]);
    }
}

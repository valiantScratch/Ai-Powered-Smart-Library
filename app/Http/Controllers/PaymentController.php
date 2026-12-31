<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Where SSLCommerz sends the member back after checkout, plus the member's
 * own payment history.
 *
 * The four callback endpoints are deliberately OUTSIDE the auth middleware
 * and exempt from CSRF (see bootstrap/app.php): they are cross-site POSTs
 * made by the gateway, which carries neither our session cookie nor a CSRF
 * token. That is safe because nothing here trusts the posted body - the
 * transaction is looked up by its random reference and then re-verified
 * server-to-server with SSLCommerz before anything is handed over.
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Gateway redirect after a completed payment.
     *
     * Runs WITHOUT a session (see the route definition), so this must not
     * flash anything - it settles the order and hands straight over to
     * returnFromGateway(), which does have a session and does the talking.
     */
    public function success(Request $request): RedirectResponse
    {
        $transactionId = (string) $request->input('tran_id');
        $payment = $this->payments->findByTransactionId($transactionId);

        if ($payment) {
            $this->payments->confirm($payment, $request->input('val_id'));
        }

        return redirect()->route('payments.return', $transactionId);
    }

    /** Gateway redirect after a declined/failed payment. */
    public function fail(Request $request): RedirectResponse
    {
        return $this->close($request, 'failed', 'The payment was declined by the gateway.');
    }

    /** Gateway redirect after the member backs out of the checkout page. */
    public function cancel(Request $request): RedirectResponse
    {
        return $this->close($request, 'cancelled', 'You cancelled the payment before it completed.');
    }

    /**
     * The member's first same-site request after the gateway hands them
     * back. Their session cookie IS sent here, so they are still logged in:
     * report the outcome and drop them back on the page they started from
     * (My Fines, Membership, Lost Books) rather than on a dead end.
     */
    public function returnFromGateway(Request $request, string $transactionId): RedirectResponse
    {
        $payment = $this->payments->findByTransactionId($transactionId);

        if (! $payment || $payment->user_id !== $request->user()->id) {
            return redirect()->route('dashboard')->with(
                'error',
                'We could not match that payment to your account. If money left your account, please contact the library with your transaction reference.'
            );
        }

        $destination = redirect()->route($payment->returnRouteName());
        $amount = number_format((float) $payment->amount, 2).' '.$payment->currency;

        return match ($payment->status) {
            'success' => $destination->with('success',
                "Payment of {$amount} received - thank you! {$payment->description()} is now settled. "
                ."Reference {$payment->transaction_id}; your receipt is under Payments."),

            'cancelled' => $destination->with('error',
                'You cancelled the payment, so nothing was charged. You can start it again whenever you are ready.'),

            'failed' => $destination->with('error',
                'That payment did not go through'.($payment->failure_reason ? ': '.$payment->failure_reason : '.')
                .' Nothing has been charged - please try again. If money did leave your account, contact the library quoting '
                .$payment->transaction_id.'.'),

            default => $destination->with('error',
                'We have not had confirmation of that payment yet. If it was completed it will settle shortly - '
                ."check Payments for reference {$payment->transaction_id}."),
        };
    }

    /**
     * Instant Payment Notification: a server-to-server POST from the
     * gateway. This is the safety net for the case where the member closes
     * the browser before being redirected back, so the order still settles.
     */
    public function ipn(Request $request): JsonResponse
    {
        $payment = $this->payments->findByTransactionId($request->input('tran_id'));

        if (! $payment) {
            Log::warning('SSLCommerz IPN for an unknown transaction', ['tran_id' => $request->input('tran_id')]);

            return response()->json(['status' => 'unknown transaction'], 404);
        }

        $status = $request->input('status');

        if (in_array($status, ['VALID', 'VALIDATED'], true)) {
            $this->payments->confirm($payment, $request->input('val_id'));
        } else {
            $this->payments->markFailed($payment, 'failed', "Gateway IPN reported status: {$status}.", $request->all());
        }

        return response()->json(['status' => 'ok']);
    }

    /** Receipt / status page for one transaction. */
    public function show(Request $request, Payment $payment): View
    {
        abort_if($payment->user_id !== $request->user()->id && ! $request->user()->isAdmin(), 403);

        return view('payments.show', ['payment' => $payment->load('user', 'payable')]);
    }

    /** The member's own payment history. */
    public function index(Request $request): View
    {
        return view('payments.index', [
            'payments' => $request->user()->payments()->latest()->paginate(15),
        ]);
    }

    /** Shared by fail()/cancel(); like success(), it has no session to flash into. */
    private function close(Request $request, string $status, string $reason): RedirectResponse
    {
        $transactionId = (string) $request->input('tran_id');
        $payment = $this->payments->findByTransactionId($transactionId);

        if ($payment) {
            $this->payments->markFailed($payment, $status, $reason, $request->all());
        }

        return redirect()->route('payments.return', $transactionId);
    }
}

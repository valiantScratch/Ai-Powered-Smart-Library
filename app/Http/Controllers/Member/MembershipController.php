<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\MembershipTier;
use App\Models\Payment;
use App\Services\MembershipService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Member self-service membership page. Members buy a plan directly - no
 * librarian approval anywhere in this flow:
 *
 * - the free Basic tier activates immediately and has no expiry;
 * - a PAID tier opens an order and sends the member straight to the
 *   SSLCommerz checkout. The plan is activated by PaymentService the
 *   moment the gateway confirms the payment, so a member who abandons
 *   checkout simply keeps the plan they already had.
 *
 * Auto-Renewal is available only for paid plans.
 */
class MembershipController extends Controller
{
    public function __construct(
        private readonly MembershipService $memberships,
        private readonly PaymentService $payments,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $current = $user->activeMembership;

        return view('member.membership.index', [
            'current' => $current,
            'currentTier' => $current?->tier,
            'tiers' => MembershipTier::orderBy('max_books')->get(),
            // An unpaid membership invoice, so the member can settle it
            // straight from this page.
            'pendingRenewal' => $user->payments()
                ->where('purpose', Payment::PURPOSE_MEMBERSHIP)
                ->where('status', 'pending')
                ->latest()
                ->first(),
            'recentPayments' => $user->payments()
                ->where('purpose', Payment::PURPOSE_MEMBERSHIP)
                ->latest()
                ->take(5)
                ->get(),
        ]);
    }

    /** Buy (or renew) a plan. */
    public function subscribe(Request $request, MembershipTier $tier): RedirectResponse
    {
        $validated = $request->validate([
            'auto_renew' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $autoRenew = (bool) ($validated['auto_renew'] ?? false);

        $current = $user->activeMembership;
        if ($tier->name === 'Basic'
            && $current?->status === 'active'
            && $current->membership_tier_id === $tier->id) {
            return redirect()->route('member.membership.index')
                ->with('success', 'Basic is already active automatically; no renewal is required.');
        }

        // Free plan: there is no transaction to process, so activate now.
        if ((float) $tier->price === 0.0) {
            $this->memberships->assign($user, $tier, months: 12, autoRenew: $autoRenew);

            return redirect()->route('member.membership.index')
                ->with('success', $tier->name === 'Basic'
                    ? 'Basic is free and stays active automatically; no renewal is required.'
                    : "You're now on the {$tier->name} plan - you can borrow up to {$tier->max_books} books for {$tier->loan_period_days} days each.");
        }

        try {
            $payment = $this->payments->forMembership($user, $tier, months: 12, autoRenew: $autoRenew);

            return redirect()->away($this->payments->checkoutUrl($payment));
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Resume an outstanding membership invoice (e.g. an auto-renewal charge). */
    public function payPending(Request $request, Payment $payment): RedirectResponse
    {
        abort_if($payment->user_id !== $request->user()->id, 403, 'This is not your payment.');

        if (! $payment->isPending()) {
            return back()->with('error', 'That payment is no longer outstanding.');
        }

        try {
            return redirect()->away($this->payments->checkoutUrl($payment));
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** The Auto-Renewal switch: OFF means nothing is ever charged automatically. */
    public function autoRenew(Request $request): RedirectResponse
    {
        $membership = $request->user()->activeMembership;

        if (! $membership) {
            return back()->with('error', 'You need an active plan before you can set Auto-Renewal.');
        }

        if ($membership->tier?->name === 'Basic') {
            return back()->with('error', 'Basic stays active automatically and has no renewal option.');
        }

        $enabled = $request->boolean('auto_renew');
        $this->memberships->setAutoRenew($membership, $enabled);

        return back()->with('success', $enabled
            ? "Auto-Renewal is ON. We'll email you a payment link when your plan is due for renewal - nothing is charged without you completing the payment."
            : 'Auto-Renewal is OFF. No automatic payment will be taken; your plan will simply end on its renewal date.');
    }
}

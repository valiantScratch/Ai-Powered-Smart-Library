<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\MembershipRenewalDueNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Membership lifecycle.
 *
 * Members buy plans themselves: the perpetual Basic tier activates on the
 * spot, while a paid tier activates when its online payment clears.
 * There is no librarian approval step - the money arriving IS the approval.
 *
 * Members may choose to receive a renewal payment link automatically, but
 * unpaid paid plans fall back to Basic on their renewal date.
 */
class MembershipService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * $months is the SUBSCRIPTION length (how long the membership itself
     * lasts, e.g. a 1-year membership) - not to be confused with
     * MembershipTier::loan_period_days, which is how long an individual
     * borrowed book may be kept before it's due.
     */
    public function assign(User $user, MembershipTier $tier, int $months = 12, bool $autoRenew = false): Membership
    {
        return DB::transaction(function () use ($user, $tier, $months, $autoRenew) {
            $isBasic = $tier->name === 'Basic';

            // Only one membership should be "active" at a time - close out
            // whatever the member currently has before opening the new one.
            $user->memberships()->where('status', 'active')->update(['status' => 'cancelled']);

            return Membership::create([
                'user_id' => $user->id,
                'membership_tier_id' => $tier->id,
                'starts_at' => now()->toDateString(),
                'expires_at' => $isBasic ? null : now()->addMonths($months)->toDateString(),
                'status' => 'active',
                'auto_renew' => $isBasic ? false : $autoRenew,
                'renewal_invoiced_at' => null,
            ]);
        });
    }

    /** The member's own Auto-Renewal switch. */
    public function setAutoRenew(Membership $membership, bool $autoRenew): Membership
    {
        if ($membership->tier?->name === 'Basic') {
            $membership->update([
                'auto_renew' => false,
                'renewal_invoiced_at' => null,
            ]);

            return $membership->fresh();
        }

        $membership->update([
            'auto_renew' => $autoRenew,
            // Turning it back on clears any earlier invoice marker so a
            // fresh renewal invoice can be raised at the next expiry.
            'renewal_invoiced_at' => $autoRenew ? $membership->renewal_invoiced_at : null,
        ]);

        $this->auditLogger->log(
            $autoRenew ? 'membership.auto_renew_enabled' : 'membership.auto_renew_disabled',
            $membership,
            'Auto-Renewal turned '.($autoRenew ? 'ON' : 'OFF')." for user #{$membership->user_id}."
        );

        return $membership->fresh();
    }

    /**
     * The daily renewal sweep (memberships:process-renewals).
     *
     * Basic memberships are perpetual and have no expiry date. An expired
     * paid plan moves to Basic on its renewal date. Auto-Renewal only raises
     * and emails a payment invoice; it does not extend the paid plan.
     */
    public function processOverdueRenewals(): int
    {
        $basic = $this->freeTier();

        if (! $basic) {
            Log::warning('Membership renewal sweep skipped: no free tier exists to fall back to.');

            return 0;
        }

        $overdue = Membership::where('status', 'active')
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', today())
            ->with(['user', 'tier'])
            ->get();

        $processed = 0;

        foreach ($overdue as $membership) {
            // Skip deactivated accounts - their memberships were already
            // cancelled on deactivation; anything left is stale data.
            if (! $membership->user) {
                continue;
            }

            $isPaidPlan = (float) ($membership->tier->price ?? 0) > 0;

            $this->downgradeToFree($membership, $basic, $isPaidPlan);

            if ($isPaidPlan && $membership->auto_renew) {
                $this->handleAutoRenewal($membership);
            }

            $processed++;
        }

        return $processed;
    }

    /**
     * Raises the auto-renewal invoice (once) and emails the member a link
     * to pay it. The paid plan still falls back to Basic while unpaid.
     */
    private function handleAutoRenewal(Membership $membership): void
    {
        if (! $membership->renewal_invoiced_at) {
            $payment = Payment::create([
                'user_id' => $membership->user_id,
                'purpose' => Payment::PURPOSE_MEMBERSHIP,
                'amount' => $membership->tier->price,
                'currency' => config('services.sslcommerz.currency', 'BDT'),
                'status' => 'pending',
                'transaction_id' => Payment::newTransactionId(),
                'meta' => [
                    'membership_tier_id' => $membership->tier->id,
                    'tier_name' => $membership->tier->name,
                    'months' => 12,
                    'auto_renew' => true,
                    'renewal_of' => $membership->id,
                ],
            ]);

            $membership->update(['renewal_invoiced_at' => now()]);

            $membership->user->notify(new MembershipRenewalDueNotification(
                $membership,
                $payment,
            ));

            $this->auditLogger->log(
                'membership.renewal_invoiced',
                $membership,
                "Auto-Renewal is ON: a {$membership->tier->name} renewal invoice of "
                .number_format((float) $membership->tier->price, 2)." Tk was raised for user #{$membership->user_id}."
            );
        }
    }

    /** Ends the current plan and puts the member on the perpetual free tier. */
    private function downgradeToFree(Membership $membership, MembershipTier $basic, bool $wasPaid): void
    {
        DB::transaction(function () use ($membership, $basic, $wasPaid) {
            $membership->update(['status' => 'expired']);

            $this->assign($membership->user, $basic);

            $reason = match (true) {
                ! $wasPaid => "Expired free plan replaced with permanent {$basic->name} for user #{$membership->user_id}.",
                (bool) $membership->auto_renew => "{$membership->tier->name} renewal was due; user #{$membership->user_id} moved to the free {$basic->name} plan until payment is completed.",
                default => "Auto-Renewal was OFF, so nothing was charged; user #{$membership->user_id}'s "
                    ."{$membership->tier->name} plan ended on {$membership->expires_at->format('d M Y')} "
                    ."and they moved to the free {$basic->name} plan.",
            };

            $this->auditLogger->log(
                $wasPaid ? 'membership.auto_downgraded' : 'membership.auto_renewed',
                $membership,
                $reason
            );
        });
    }

    /** The cheapest free tier - the plan everybody falls back to. */
    public function freeTier(): ?MembershipTier
    {
        return MembershipTier::where(fn ($q) => $q->where('price', 0)->orWhereNull('price'))
            ->orderBy('max_books')
            ->first();
    }
}

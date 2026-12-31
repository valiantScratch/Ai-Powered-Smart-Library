<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\MembershipRenewalDueNotification;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Covers the renewal rules. Memberships due on or before their renewal
 * date (expires_at) are swept daily:
 *
 * - the member moves to the free Basic tier;
 * - if Auto-Renewal is ON, a renewal invoice is raised and emailed once.
 *
 * The free Basic tier is perpetual, and anything not yet due is left alone.
 */
class MembershipRenewalTest extends TestCase
{
    use RefreshDatabase;

    private MembershipTier $basic;

    private MembershipTier $premium;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basic = MembershipTier::create(['name' => 'Basic', 'max_books' => 2, 'loan_period_days' => 7, 'price' => 0]);
        $this->premium = MembershipTier::create(['name' => 'Premium', 'max_books' => 10, 'loan_period_days' => 30, 'price' => 500]);
    }

    private function membershipDueOn(User $user, MembershipTier $tier, string $expiresAt, bool $autoRenew = false): Membership
    {
        return Membership::create([
            'user_id' => $user->id,
            'membership_tier_id' => $tier->id,
            'starts_at' => now()->subYear(),
            'expires_at' => $expiresAt,
            'status' => 'active',
            'auto_renew' => $autoRenew,
        ]);
    }

    public function test_paid_plan_is_downgraded_on_its_renewal_date(): void
    {
        $member = User::factory()->create();
        $old = $this->membershipDueOn($member, $this->premium, today()->toDateString());

        $this->artisan('memberships:process-renewals')->assertSuccessful();

        $this->assertSame('expired', $old->fresh()->status);
        $member = $member->fresh();
        $this->assertTrue($member->hasActiveMembership());
        $this->assertSame('Basic', $member->activeMembership->tier->name);
        $this->assertSame(2, $member->currentBorrowLimit());
    }

    public function test_basic_plan_is_perpetual_and_never_enters_the_renewal_sweep(): void
    {
        $member = User::factory()->create();
        $membership = app(MembershipService::class)->assign(
            $member,
            $this->basic,
            months: 12,
            autoRenew: true,
        );

        $this->assertNull($membership->expires_at);
        $this->assertFalse($membership->auto_renew);
        $this->assertTrue($member->fresh()->hasActiveMembership());

        app(MembershipService::class)->setAutoRenew($membership, true);
        $this->assertFalse($membership->fresh()->auto_renew);

        $this->artisan('memberships:process-renewals')->assertSuccessful();

        $this->assertSame('active', $membership->fresh()->status);
        $this->assertNull($membership->fresh()->expires_at);
        $this->assertSame(1, $member->memberships()->count());
    }

    public function test_memberships_not_yet_due_are_left_untouched(): void
    {
        $member = User::factory()->create();
        $current = $this->membershipDueOn($member, $this->premium, now()->addDays(10)->toDateString());

        $this->artisan('memberships:process-renewals')->assertSuccessful();

        $this->assertSame('active', $current->fresh()->status);
        $this->assertSame('Premium', $member->fresh()->activeMembership->tier->name);
    }

    /** Auto-Renewal OFF is the business rule "no automatic payment will be deducted". */
    public function test_auto_renewal_off_charges_nothing_and_ends_the_plan(): void
    {
        Notification::fake();

        $member = User::factory()->create();
        $this->membershipDueOn($member, $this->premium, today()->toDateString(), autoRenew: false);

        $this->artisan('memberships:process-renewals')->assertSuccessful();

        $this->assertSame(0, Payment::count());
        Notification::assertNothingSent();
        $this->assertSame('Basic', $member->fresh()->activeMembership->tier->name);
    }

    public function test_auto_renewal_on_raises_one_invoice_and_downgrades_to_basic_until_payment(): void
    {
        Notification::fake();

        $member = User::factory()->create();
        $membership = $this->membershipDueOn($member, $this->premium, today()->toDateString(), autoRenew: true);

        $this->artisan('memberships:process-renewals')->assertSuccessful();

        // The expired plan is closed, Basic is active, and one invoice/email is created.
        $this->assertSame('expired', $membership->fresh()->status);
        $this->assertSame('Basic', $member->fresh()->activeMembership->tier->name);
        Notification::assertSentTo($member, MembershipRenewalDueNotification::class);

        $payment = Payment::firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('500.00', $payment->amount);

        // Running the sweep again must NOT raise a second invoice.
        $this->artisan('memberships:process-renewals')->assertSuccessful();
        $this->assertSame(1, Payment::count());
    }

    public function test_due_plan_with_an_existing_renewal_invoice_downgrades_to_basic(): void
    {
        Notification::fake();

        $member = User::factory()->create();
        $membership = $this->membershipDueOn($member, $this->premium, now()->subDays(30)->toDateString(), autoRenew: true);
        $membership->update(['renewal_invoiced_at' => now()->subDays(8)]);

        $this->artisan('memberships:process-renewals')->assertSuccessful();

        $this->assertSame('expired', $membership->fresh()->status);
        $fresh = $member->fresh();
        $this->assertSame('Basic', $fresh->activeMembership->tier->name);
        $this->assertNull($fresh->activeMembership->expires_at);
        $this->assertFalse($fresh->activeMembership->auto_renew);
    }
}

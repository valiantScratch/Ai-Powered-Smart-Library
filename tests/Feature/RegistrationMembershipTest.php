<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\MembershipTier;
use App\Models\Payment;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

/**
 * Covers membership onboarding and direct purchase: new registrations get
 * the free Basic plan automatically but wait for admin approval, free tiers
 * activate instantly, and a PAID tier sends the member to the payment gateway.
 *
 * The gateway is faked throughout - no real API calls.
 */
class RegistrationMembershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.sslcommerz.store_id', 'test_store');
        config()->set('services.sslcommerz.store_password', 'test_password');
        config()->set('services.sslcommerz.sandbox', true);
    }

    private function seedTiers(): void
    {
        MembershipTier::create(['name' => 'Basic', 'max_books' => 2, 'loan_period_days' => 7, 'price' => 0]);
        MembershipTier::create(['name' => 'Standard', 'max_books' => 5, 'loan_period_days' => 14, 'price' => 200]);
        MembershipTier::create(['name' => 'Premium', 'max_books' => 10, 'loan_period_days' => 30, 'price' => 500]);
    }

    /** The gateway agreeing to open a checkout session. */
    private function fakeCheckoutSession(): void
    {
        Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => Http::response([
                'status' => 'SUCCESS',
                'sessionkey' => 'SESSION123',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/EasyCheckOut/testcde123',
            ]),
        ]);
    }

    public function test_registration_requires_student_id_and_waits_for_admin_approval_with_basic_membership(): void
    {
        $registrationData = [
            'name' => 'New Student',
            'email' => 'new.student@example.test',
            'student_id' => '00125',
            'password' => 'secret-password-123',
            'password_confirmation' => 'secret-password-123',
        ];
        $request = Mockery::mock(RegisterRequest::class);
        $request->shouldReceive('validated')->once()->andReturn($registrationData);

        $response = app(AuthController::class)->register($request, app(MembershipService::class));

        $this->assertSame(route('login'), $response->getTargetUrl());
        $this->assertGuest();

        $user = User::where('email', 'new.student@example.test')->firstOrFail();
        $basic = MembershipTier::where('name', 'Basic')->firstOrFail();

        $this->assertSame('00125', $user->student_id);
        $this->assertNull($user->approved_at);
        $this->assertFalse($user->isApproved());
        $this->assertTrue($user->hasActiveMembership());
        $this->assertSame('Basic', $user->activeMembership->tier->name);
        $this->assertNull($user->activeMembership->expires_at);
        $this->assertFalse($user->activeMembership->auto_renew);
        $this->assertSame(0.0, (float) $basic->price);
        $this->assertSame(2, $user->currentBorrowLimit());
    }

    public function test_registration_rejects_missing_or_duplicate_student_ids(): void
    {
        $payload = [
            'name' => 'New Student',
            'email' => 'new.student@example.test',
            'password' => 'secret-password-123',
            'password_confirmation' => 'secret-password-123',
        ];
        $rules = (new RegisterRequest)->rules();

        $missingStudentId = Validator::make($payload, $rules);
        $this->assertTrue($missingStudentId->fails());
        $this->assertTrue($missingStudentId->errors()->has('student_id'));

        $nonNumericStudentId = Validator::make($payload + ['student_id' => 'STU-00125'], $rules);
        $this->assertTrue($nonNumericStudentId->fails());
        $this->assertTrue($nonNumericStudentId->errors()->has('student_id'));

        $validStudentId = Validator::make($payload + ['student_id' => '00125'], $rules);
        $this->assertFalse($validStudentId->fails());

        User::factory()->create(['student_id' => '00125']);
        $duplicateStudentId = Validator::make($payload + ['student_id' => '00125'], $rules);
        $this->assertTrue($duplicateStudentId->fails());
        $this->assertTrue($duplicateStudentId->errors()->has('student_id'));
    }

    public function test_pending_account_cannot_log_in_before_admin_approval(): void
    {
        $member = User::factory()->create(['approved_at' => null]);
        $session = Mockery::mock(Store::class);
        $session->shouldReceive('invalidate')->once();
        $session->shouldReceive('regenerateToken')->once();
        $request = Mockery::mock(LoginRequest::class);
        $request->shouldReceive('validated')->once()->andReturn([
            'email' => $member->student_id,
            'password' => 'password',
        ]);
        $request->shouldReceive('ip')->andReturn('127.0.0.1');
        $request->shouldReceive('boolean')->with('remember')->andReturn(false);
        $request->shouldReceive('session')->andReturn($session);
        Auth::shouldReceive('attempt')
            ->once()
            ->with(['student_id' => $member->student_id, 'password' => 'password'], false)
            ->andReturn(true);
        Auth::shouldReceive('user')->once()->andReturn($member);
        Auth::shouldReceive('logout')->once();

        $response = app(AuthController::class)->login($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertFalse($member->isApproved());
    }

    public function test_login_uses_email_when_the_identifier_is_an_email_address(): void
    {
        $member = User::factory()->create();
        $request = Mockery::mock(LoginRequest::class);
        $request->shouldReceive('validated')->once()->andReturn([
            'email' => $member->email,
            'password' => 'password',
        ]);
        $request->shouldReceive('ip')->andReturn('127.0.0.1');
        $request->shouldReceive('boolean')->with('remember')->andReturn(false);
        Auth::shouldReceive('attempt')
            ->once()
            ->with(['email' => $member->email, 'password' => 'password'], false)
            ->andReturn(false);

        $response = app(AuthController::class)->login($request);

        $this->assertSame(302, $response->getStatusCode());
    }

    public function test_login_identifier_validation_accepts_email_addresses_and_numeric_student_ids(): void
    {
        $rules = (new LoginRequest)->rules();

        foreach (['member@example.test', '00125'] as $identifier) {
            $validator = Validator::make([
                'email' => $identifier,
                'password' => 'password',
            ], $rules);

            $this->assertFalse($validator->fails());
        }
    }

    public function test_choosing_a_free_plan_activates_it_instantly(): void
    {
        $this->seedTiers();
        Http::fake(); // buying a free plan must not touch the gateway

        $member = User::factory()->create();
        $basic = MembershipTier::where('name', 'Basic')->firstOrFail();

        $this->actingAs($member)->post("/member/membership/subscribe/{$basic->id}");

        $this->assertTrue($member->fresh()->hasActiveMembership());
        $this->assertSame('Basic', $member->fresh()->activeMembership->tier->name);
        $this->assertNull($member->fresh()->activeMembership->expires_at);
        $this->assertFalse($member->fresh()->activeMembership->auto_renew);
        $this->assertSame(0, Payment::count());
        Http::assertNothingSent();
    }

    public function test_buying_a_paid_plan_sends_the_member_to_the_gateway_without_changing_the_plan_yet(): void
    {
        $this->seedTiers();
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        app(MembershipService::class)->assign($member, MembershipTier::where('name', 'Basic')->firstOrFail());
        $standard = MembershipTier::where('name', 'Standard')->firstOrFail();

        $response = $this->actingAs($member)->post("/member/membership/subscribe/{$standard->id}");

        $response->assertRedirect('https://sandbox.sslcommerz.com/EasyCheckOut/testcde123');

        // Nothing has been handed over yet - only a pending order exists.
        $this->assertSame('Basic', $member->fresh()->activeMembership->tier->name);

        $payment = Payment::firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('200.00', $payment->amount);
        $this->assertSame($standard->id, $payment->meta['membership_tier_id']);
    }

    public function test_a_confirmed_gateway_payment_activates_the_plan(): void
    {
        $this->seedTiers();
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        app(MembershipService::class)->assign($member, MembershipTier::where('name', 'Basic')->firstOrFail());
        $standard = MembershipTier::where('name', 'Standard')->firstOrFail();

        $this->actingAs($member)->post("/member/membership/subscribe/{$standard->id}", ['auto_renew' => 1]);
        $payment = Payment::firstOrFail();

        // The gateway now confirms the transaction when we re-verify it.
        Http::fake([
            'sandbox.sslcommerz.com/validator/*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $payment->transaction_id,
                'amount' => '200.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK123',
                'card_type' => 'VISA-Dutch Bangla',
            ]),
        ]);

        $this->post('/payments/success', [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VAL123',
        ])->assertRedirect(route('payments.return', $payment->transaction_id));

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('Standard', $member->fresh()->activeMembership->tier->name);
        $this->assertSame(5, $member->fresh()->currentBorrowLimit());
        $this->assertTrue($member->fresh()->activeMembership->auto_renew);
    }

    public function test_a_tampered_callback_amount_does_not_activate_the_plan(): void
    {
        $this->seedTiers();
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        app(MembershipService::class)->assign($member, MembershipTier::where('name', 'Basic')->firstOrFail());
        $premium = MembershipTier::where('name', 'Premium')->firstOrFail();

        $this->actingAs($member)->post("/member/membership/subscribe/{$premium->id}");
        $payment = Payment::firstOrFail();

        // The gateway says only 1 Tk was actually paid for a 500 Tk plan.
        Http::fake([
            'sandbox.sslcommerz.com/validator/*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $payment->transaction_id,
                'amount' => '1.00',
                'currency' => 'BDT',
            ]),
        ]);

        $this->post('/payments/success', [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VAL123',
        ]);

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('Basic', $member->fresh()->activeMembership->tier->name);
    }

    public function test_a_cancelled_payment_leaves_the_existing_plan_alone(): void
    {
        $this->seedTiers();
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        app(MembershipService::class)->assign($member, MembershipTier::where('name', 'Basic')->firstOrFail());
        $standard = MembershipTier::where('name', 'Standard')->firstOrFail();

        $this->actingAs($member)->post("/member/membership/subscribe/{$standard->id}");
        $payment = Payment::firstOrFail();

        $this->post('/payments/cancel', ['tran_id' => $payment->transaction_id]);

        $this->assertSame('cancelled', $payment->fresh()->status);
        $this->assertSame('Basic', $member->fresh()->activeMembership->tier->name);
    }

    public function test_a_member_can_turn_auto_renewal_on_and_off(): void
    {
        $this->seedTiers();

        $member = User::factory()->create();
        $membership = app(MembershipService::class)->assign($member, MembershipTier::where('name', 'Standard')->firstOrFail());

        $this->assertFalse($membership->auto_renew);

        $this->actingAs($member)->post('/member/membership/auto-renew', ['auto_renew' => 1]);
        $this->assertTrue($member->fresh()->activeMembership->auto_renew);

        $this->actingAs($member)->post('/member/membership/auto-renew', ['auto_renew' => 0]);
        $this->assertFalse($member->fresh()->activeMembership->auto_renew);
    }
}

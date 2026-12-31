<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\Payment;
use App\Models\User;
use App\Services\LostBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Covers the two non-membership money flows - fines and lost-book
 * settlements - end to end through the gateway, plus the rules that keep
 * the callbacks safe:
 *
 * - nothing is settled until SSLCommerz confirms the transaction
 *   server-to-server (a forged callback body is not enough);
 * - a duplicate callback (browser redirect racing the IPN) must not
 *   fulfil the same order twice;
 * - a member cannot pay somebody else's fine.
 *
 * The gateway is faked throughout - no real API calls.
 */
class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.sslcommerz.store_id', 'test_store');
        config()->set('services.sslcommerz.store_password', 'test_password');
        config()->set('services.sslcommerz.sandbox', true);
    }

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

    private function fakeValidator(Payment $payment, string $amount, string $status = 'VALID'): void
    {
        Http::fake([
            'sandbox.sslcommerz.com/validator/*' => Http::response([
                'status' => $status,
                'tran_id' => $payment->transaction_id,
                'amount' => $amount,
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK123',
            ]),
        ]);
    }

    private function makeOverdueFine(User $member, float $amount = 45): Fine
    {
        $copy = BookCopy::factory()->create(['book_id' => Book::factory()->create()->id, 'status' => 'on_loan']);

        $loan = Loan::create([
            'user_id' => $member->id,
            'book_copy_id' => $copy->id,
            'issued_by' => User::factory()->admin()->create()->id,
            'issued_at' => now()->subDays(20),
            'due_at' => now()->subDays(5),
            'status' => 'active',
        ]);

        return Fine::create([
            'loan_id' => $loan->id,
            'user_id' => $member->id,
            'days_late' => 5,
            'amount' => $amount,
            'status' => 'unpaid',
        ]);
    }

    // ---------------------------------------------------------------
    // Fines
    // ---------------------------------------------------------------

    public function test_a_member_pays_a_fine_online_and_it_is_marked_paid(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $fine = $this->makeOverdueFine($member);

        $this->actingAs($member)->post("/member/fines/{$fine->id}/pay")
            ->assertRedirect('https://sandbox.sslcommerz.com/EasyCheckOut/testcde123');

        $payment = Payment::firstOrFail();
        $this->assertSame('unpaid', $fine->fresh()->status, 'the fine must not clear before the money arrives');

        $this->fakeValidator($payment, '45.00');

        $this->post('/payments/success', [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VAL123',
        ]);

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $fine->fresh()->status);
        $this->assertNotNull($fine->fresh()->paid_at);
    }

    public function test_a_member_cannot_pay_someone_elses_fine(): void
    {
        $this->fakeCheckoutSession();

        $owner = User::factory()->create();
        $fine = $this->makeOverdueFine($owner);

        $this->actingAs(User::factory()->create())
            ->post("/member/fines/{$fine->id}/pay")
            ->assertForbidden();

        $this->assertSame(0, Payment::count());
    }

    public function test_an_unverifiable_callback_does_not_clear_the_fine(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $fine = $this->makeOverdueFine($member);
        $this->actingAs($member)->post("/member/fines/{$fine->id}/pay");
        $payment = Payment::firstOrFail();

        // The gateway says this transaction is not valid, whatever the
        // browser posted back to us.
        $this->fakeValidator($payment, '45.00', status: 'INVALID_TRANSACTION');

        $this->post('/payments/success', [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VAL123',
        ]);

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('unpaid', $fine->fresh()->status);
    }

    public function test_a_repeated_callback_does_not_settle_the_same_order_twice(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $fine = $this->makeOverdueFine($member);
        $this->actingAs($member)->post("/member/fines/{$fine->id}/pay");
        $payment = Payment::firstOrFail();

        $this->fakeValidator($payment, '45.00');

        // Browser redirect, then the IPN for the same transaction.
        $this->post('/payments/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL123']);
        $paidAt = $fine->fresh()->paid_at;

        $this->post('/payments/ipn', [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VAL123',
            'status' => 'VALID',
        ])->assertOk();

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertEquals($paidAt, $fine->fresh()->paid_at, 'the fine must not be settled a second time');
    }

    // ---------------------------------------------------------------
    // Lost books
    // ---------------------------------------------------------------

    public function test_a_lost_book_case_stays_open_until_the_charge_is_paid_online(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $book = Book::factory()->create(['market_price' => 500]);
        $copy = BookCopy::factory()->create(['book_id' => $book->id, 'status' => 'on_loan']);

        $loan = Loan::create([
            'user_id' => $member->id,
            'book_copy_id' => $copy->id,
            'issued_by' => User::factory()->admin()->create()->id,
            'issued_at' => now()->subDays(10),
            'due_at' => now()->addDays(5),
            'status' => 'active',
        ]);

        $lostBookService = app(LostBookService::class);
        $case = $lostBookService->report($loan, $member);

        // Librarian raises the charge: market price + 20% processing charge.
        $case = $lostBookService->chargeForPayment($case);

        $this->assertSame('awaiting_payment', $case->status);
        $this->assertSame('600.00', $case->total_payable);
        $this->assertSame('100.00', $case->processing_charge);

        $this->actingAs($member)->post("/member/lost-books/{$case->id}/pay")
            ->assertRedirect('https://sandbox.sslcommerz.com/EasyCheckOut/testcde123');

        $payment = Payment::where('purpose', Payment::PURPOSE_LOST_BOOK)->firstOrFail();
        $this->assertSame('awaiting_payment', $case->fresh()->status);

        $this->fakeValidator($payment, '600.00');

        $this->post('/payments/success', [
            'tran_id' => $payment->transaction_id,
            'val_id' => 'VAL123',
        ]);

        $case = $case->fresh();
        $this->assertSame('resolved', $case->status);
        $this->assertNotNull($case->resolved_at);
    }

    public function test_a_lost_book_charge_cannot_be_paid_twice(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $case = LostBook::create([
            'loan_id' => Loan::create([
                'user_id' => $member->id,
                'book_copy_id' => BookCopy::factory()->create(['book_id' => Book::factory()->create()->id])->id,
                'issued_by' => User::factory()->admin()->create()->id,
                'issued_at' => now()->subDays(10),
                'due_at' => now()->addDays(5),
                'status' => 'lost',
            ])->id,
            'book_copy_id' => BookCopy::factory()->create(['book_id' => Book::factory()->create()->id])->id,
            'user_id' => $member->id,
            'status' => 'resolved',
            'resolution_type' => 'payment',
            'total_payable' => 600,
        ]);

        $this->actingAs($member)->post("/member/lost-books/{$case->id}/pay")
            ->assertSessionHas('error');

        $this->assertSame(0, Payment::count());
    }

    // ---------------------------------------------------------------
    // Coming back from the gateway
    // ---------------------------------------------------------------

    /**
     * Regression: the gateway hands the member back with a CROSS-SITE POST.
     * Our session cookie is SameSite=Lax so the browser withholds it, and if
     * StartSession runs on that request Laravel mints a fresh empty session
     * and sets it on the response - overwriting the member's real session
     * cookie and logging them out mid-payment.
     *
     * The callback routes therefore run with no session middleware at all,
     * and the proof is that they set no session cookie on the way out.
     */
    public function test_the_gateway_callback_never_replaces_the_members_session_cookie(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $fine = $this->makeOverdueFine($member);
        $this->actingAs($member)->post("/member/fines/{$fine->id}/pay");
        $payment = Payment::firstOrFail();

        $this->fakeValidator($payment, '45.00');

        $sessionCookie = config('session.cookie');

        // Positive control: an ordinary session-backed route DOES set the
        // cookie. Without this the assertions below could pass simply
        // because nothing ever sets a session cookie in the test harness.
        $this->assertContains(
            $sessionCookie,
            array_map(
                fn ($cookie) => $cookie->getName(),
                $this->actingAs($member)->get(route('member.fines.index'))->headers->getCookies()
            ),
            'sanity check: a normal page is expected to set the session cookie'
        );

        foreach (['success', 'fail', 'cancel'] as $outcome) {
            $response = $this->post("/payments/{$outcome}", [
                'tran_id' => $payment->transaction_id,
                'val_id' => 'VAL123',
            ]);

            $names = array_map(fn ($cookie) => $cookie->getName(), $response->headers->getCookies());

            $this->assertNotContains(
                $sessionCookie,
                $names,
                "the {$outcome} callback must not issue a session cookie - doing so logs the member out"
            );
        }
    }

    public function test_a_settled_payment_returns_the_member_to_the_page_they_started_from(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $fine = $this->makeOverdueFine($member);
        $this->actingAs($member)->post("/member/fines/{$fine->id}/pay");
        $payment = Payment::firstOrFail();

        $this->fakeValidator($payment, '45.00');
        $this->post('/payments/success', ['tran_id' => $payment->transaction_id, 'val_id' => 'VAL123']);

        // The same-site GET that follows: still authenticated, and dropped
        // back on My Fines rather than a dead end.
        $this->actingAs($member)
            ->get(route('payments.return', $payment->transaction_id))
            ->assertRedirect(route('member.fines.index'))
            ->assertSessionHas('success');
    }

    public function test_a_cancelled_payment_returns_with_a_reassuring_message(): void
    {
        $this->fakeCheckoutSession();

        $member = User::factory()->create();
        $fine = $this->makeOverdueFine($member);
        $this->actingAs($member)->post("/member/fines/{$fine->id}/pay");
        $payment = Payment::firstOrFail();

        $this->post('/payments/cancel', ['tran_id' => $payment->transaction_id]);

        $this->actingAs($member)
            ->get(route('payments.return', $payment->transaction_id))
            ->assertRedirect(route('member.fines.index'))
            ->assertSessionHas('error');
    }

    /** Each purpose goes back to its own screen. */
    public function test_a_membership_payment_returns_to_the_membership_page(): void
    {
        $member = User::factory()->create();

        $payment = Payment::create([
            'user_id' => $member->id,
            'purpose' => Payment::PURPOSE_MEMBERSHIP,
            'amount' => 500,
            'currency' => 'BDT',
            'status' => 'success',
            'transaction_id' => 'SL-TEST-MEMBERSHIP',
            'meta' => ['tier_name' => 'Premium', 'months' => 12],
        ]);

        $this->actingAs($member)
            ->get(route('payments.return', $payment->transaction_id))
            ->assertRedirect(route('member.membership.index'));
    }

    public function test_a_member_cannot_be_returned_onto_someone_elses_payment(): void
    {
        $payment = Payment::create([
            'user_id' => User::factory()->create()->id,
            'purpose' => Payment::PURPOSE_FINE,
            'amount' => 50,
            'currency' => 'BDT',
            'status' => 'success',
            'transaction_id' => 'SL-TEST-OTHER',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('payments.return', $payment->transaction_id))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    // ---------------------------------------------------------------
    // Configuration
    // ---------------------------------------------------------------

    public function test_an_unconfigured_gateway_reports_a_clear_error_instead_of_failing_silently(): void
    {
        config()->set('services.sslcommerz.store_id', null);
        config()->set('services.sslcommerz.store_password', null);
        Http::fake();

        $member = User::factory()->create();
        $fine = $this->makeOverdueFine($member);

        $this->actingAs($member)->post("/member/fines/{$fine->id}/pay")
            ->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertSame('unpaid', $fine->fresh()->status);
    }
}

<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\AuthController;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\NotificationLog;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\BookIssuedNotification;
use App\Notifications\BookReturnedNotification;
use App\Notifications\LostBookResolutionNotification;
use App\Notifications\PaymentReceiptNotification;
use App\Notifications\ReservationDecidedNotification;
use App\Notifications\WelcomeNotification;
use App\Services\IssueBookService;
use App\Services\LostBookService;
use App\Services\MembershipService;
use App\Services\Notifier;
use App\Services\PaymentService;
use App\Services\ReservationService;
use App\Services\ReturnBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\TestCase;

/**
 * Emails that fire from ACTIVITY rather than from the nightly scheduler.
 *
 * The system used to send email only from five daily commands, so a member
 * who borrowed a book heard nothing until a reminder two days before it was
 * due - and heard nothing at all if `schedule:work` was not running, which
 * is the normal state of a machine nobody has started the scheduler on.
 */
class ActivityNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $member = User::factory()->create();

        Membership::create([
            'user_id' => $member->id,
            'membership_tier_id' => MembershipTier::create([
                'name' => 'Test plan',
                'max_books' => 3,
                'loan_period_days' => 14,
                'price' => 0,
            ])->id,
            'starts_at' => now()->subMonth(),
            'expires_at' => now()->addMonths(6),
            'status' => 'active',
        ]);

        return $member->fresh();
    }

    private function availableCopy(): BookCopy
    {
        return BookCopy::factory()->create([
            'book_id' => Book::factory()->create()->id,
            'status' => 'available',
        ]);
    }

    // ---------------------------------------------------------------
    // Circulation
    // ---------------------------------------------------------------

    public function test_issuing_a_book_emails_the_member_immediately(): void
    {
        Notification::fake();

        $member = $this->member();
        $loan = app(IssueBookService::class)->issue($member, $this->availableCopy(), User::factory()->admin()->create());

        Notification::assertSentTo($member, BookIssuedNotification::class);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $member->id,
            'type' => 'book_issued',
            'related_id' => $loan->id,
        ]);
    }

    public function test_returning_on_time_emails_a_receipt_with_no_fine(): void
    {
        Notification::fake();

        $member = $this->member();
        $loan = app(IssueBookService::class)->issue($member, $this->availableCopy(), User::factory()->admin()->create());

        app(ReturnBookService::class)->return($loan, User::factory()->admin()->create());

        Notification::assertSentTo($member, BookReturnedNotification::class);
        $this->assertDatabaseHas('notification_logs', ['user_id' => $member->id, 'type' => 'book_returned']);
    }

    /** A fine is created during the return, so the return email is where the member learns of it. */
    public function test_returning_late_announces_the_fine_in_the_same_email(): void
    {
        Notification::fake();

        $member = $this->member();
        $admin = User::factory()->admin()->create();
        $loan = app(IssueBookService::class)->issue($member, $this->availableCopy(), $admin);

        $loan->update(['due_at' => now()->subDays(5)->toDateString()]);

        app(ReturnBookService::class)->return($loan->fresh(), $admin);

        $fine = Fine::where('loan_id', $loan->id)->firstOrFail();

        Notification::assertSentTo($member, BookReturnedNotification::class);

        // ...and the nightly fine-notice command must not email the same
        // charge a second time.
        $this->assertTrue(app(Notifier::class)->alreadySent($member, 'fine_notice', $fine));
    }

    // ---------------------------------------------------------------
    // Reservations
    // ---------------------------------------------------------------

    public function test_approving_a_reservation_emails_the_member_at_once(): void
    {
        Notification::fake();

        $member = $this->member();
        $copy = $this->availableCopy();
        $reservation = Reservation::create([
            'book_id' => $copy->book_id,
            'user_id' => $member->id,
            'status' => 'pending',
        ]);

        app(ReservationService::class)->approve($reservation, User::factory()->admin()->create());

        Notification::assertSentTo($member, ReservationDecidedNotification::class);
        // Logged under the same type the nightly sweep uses, so it will not
        // email the member about this hold all over again.
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $member->id,
            'type' => 'reservation_ready',
            'related_id' => $reservation->id,
        ]);
    }

    public function test_rejecting_a_reservation_tells_the_member_why(): void
    {
        Notification::fake();

        $member = $this->member();
        $reservation = Reservation::create([
            'book_id' => Book::factory()->create()->id,
            'user_id' => $member->id,
            'status' => 'pending',
        ]);

        app(ReservationService::class)->reject($reservation, User::factory()->admin()->create());

        Notification::assertSentTo($member, ReservationDecidedNotification::class);
    }

    // ---------------------------------------------------------------
    // Money
    // ---------------------------------------------------------------

    public function test_a_successful_payment_emails_a_receipt_exactly_once(): void
    {
        Notification::fake();

        $member = $this->member();
        $fine = Fine::create([
            'loan_id' => Loan::create([
                'user_id' => $member->id,
                'book_copy_id' => $this->availableCopy()->id,
                'issued_by' => User::factory()->admin()->create()->id,
                'issued_at' => now()->subDays(20),
                'due_at' => now()->subDays(5),
                'status' => 'active',
            ])->id,
            'user_id' => $member->id,
            'days_late' => 5,
            'amount' => 45,
            'status' => 'unpaid',
        ]);

        $payment = app(PaymentService::class)->forFine($fine);

        // The browser callback and the IPN both settle the same order - the
        // member must still get exactly one receipt.
        app(PaymentService::class)->markSuccessful($payment, 'val-1', []);
        app(PaymentService::class)->markSuccessful($payment->fresh(), 'val-1', []);

        Notification::assertSentToTimes($member, PaymentReceiptNotification::class, 1);
    }

    public function test_charging_for_a_lost_book_emails_the_amount_owed(): void
    {
        Notification::fake();

        $member = $this->member();
        $copy = $this->availableCopy();
        $copy->book->update(['market_price' => 500]);

        $lostBook = LostBook::create([
            'loan_id' => Loan::create([
                'user_id' => $member->id,
                'book_copy_id' => $copy->id,
                'issued_by' => User::factory()->admin()->create()->id,
                'issued_at' => now()->subDays(30),
                'due_at' => now()->subDays(10),
                'status' => 'lost',
            ])->id,
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'status' => 'reported',
            'reported_by' => User::factory()->admin()->create()->id,
        ]);

        app(LostBookService::class)->chargeForPayment($lostBook);

        Notification::assertSentTo($member, LostBookResolutionNotification::class);
        $this->assertDatabaseHas('notification_logs', ['user_id' => $member->id, 'type' => 'lost_book_charged']);
    }

    // ---------------------------------------------------------------
    // Registration
    // ---------------------------------------------------------------

    public function test_approving_a_new_registration_sends_a_welcome_email(): void
    {
        Notification::fake();

        MembershipTier::create(['name' => 'Basic', 'max_books' => 2, 'loan_period_days' => 7, 'price' => 0]);

        $request = Mockery::mock(RegisterRequest::class);
        $request->shouldReceive('validated')->once()->andReturn([
            'name' => 'New Member',
            'email' => 'new.member@example.test',
            'student_id' => '99001',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        app(AuthController::class)->register($request, app(MembershipService::class));

        $member = User::where('email', 'new.member@example.test')->firstOrFail();
        Notification::assertNotSentTo($member, WelcomeNotification::class);

        app(AdminMemberController::class)->approve($member, app(Notifier::class));

        Notification::assertSentTo($member, WelcomeNotification::class);
    }

    // ---------------------------------------------------------------
    // Failure handling
    // ---------------------------------------------------------------

    /**
     * The desk cannot stop working because an SMTP server is down. The send
     * failure is recorded for the admin instead of thrown at the librarian.
     */
    public function test_a_mail_failure_does_not_break_the_action_and_is_recorded(): void
    {
        Notification::fake();
        Notification::shouldReceive('send')->never();

        $member = $this->member();

        // A notifiable whose notify() blows up, standing in for a dead mailer.
        $notifier = app(Notifier::class);

        $broken = new class extends User
        {
            protected $table = 'users';

            public function notify($instance)
            {
                throw new \RuntimeException('Connection could not be established with host smtp.example.test');
            }
        };

        $broken->forceFill($member->getAttributes())->exists = true;

        $sent = $notifier->send($broken, new WelcomeNotification('Basic'), 'welcome', null);

        $this->assertFalse($sent);

        $log = NotificationLog::where('user_id', $member->id)->where('type', 'welcome')->firstOrFail();
        $this->assertTrue(data_get($log->payload, 'failed'));
        $this->assertStringContainsString('Connection could not be established', data_get($log->payload, 'error'));
    }
}

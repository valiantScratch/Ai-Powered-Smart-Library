<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MembershipTierController as AdminMembershipTierController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Member\ReservationController as MemberReservationController;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationDecidedNotification;
use App\Services\IssueBookService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use RuntimeException;
use Tests\TestCase;

/**
 * Covers the reservation workflow business rules: requests start as
 * 'pending' until a librarian approves them or the closing-time sweep
 * rejects them; approval holds an available copy immediately or joins the
 * FIFO queue, with max 3 members waiting per title and one live request per
 * member per title.
 */
class ReservationQueueTest extends TestCase
{
    use RefreshDatabase;

    private function makeMember(string $tierName = 'Basic', int $maxBooks = 2): User
    {
        $tier = MembershipTier::firstOrCreate(
            ['name' => $tierName],
            ['max_books' => $maxBooks, 'loan_period_days' => 7]
        );

        $user = User::factory()->create();

        Membership::create([
            'user_id' => $user->id,
            'membership_tier_id' => $tier->id,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addYear(),
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_a_new_reservation_request_is_pending_until_approved(): void
    {
        $book = Book::factory()->create();
        $service = app(ReservationService::class);

        $reservation = $service->reserve($this->makeMember(), $book);

        $this->assertSame('pending', $reservation->status);
        $this->assertNull($reservation->queue_position);
        $this->assertNotNull($reservation->approval_deadline_at);
    }

    public function test_approving_holds_an_available_copy_immediately(): void
    {
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create(['book_id' => $book->id, 'status' => 'available']);
        $service = app(ReservationService::class);
        $admin = User::factory()->admin()->create();

        $reservation = $service->approve($service->reserve($this->makeMember(), $book), $admin);

        $this->assertSame('ready', $reservation->status);
        $this->assertSame($copy->id, $reservation->held_copy_id);
        $this->assertNotNull($reservation->pickup_deadline);
        $this->assertSame('reserved', $copy->fresh()->status);
    }

    public function test_ready_reservations_share_the_requesters_next_8_pm_cutoff(): void
    {
        Notification::fake();
        $timezone = 'America/New_York';
        $admin = User::factory()->admin()->create();
        $service = app(ReservationService::class);
        $expectedLocalDeadline = Carbon::parse('2026-12-30 20:00:00', $timezone);

        $this->travelTo(Carbon::parse('2026-12-30 10:15:00', $timezone)->setTimezone(config('app.timezone')));
        $firstBook = Book::factory()->create();
        BookCopy::factory()->create(['book_id' => $firstBook->id, 'status' => 'available']);
        $first = $service->approve($service->reserve($this->makeMember(), $firstBook, $timezone), $admin);

        $this->travelTo(Carbon::parse('2026-12-30 19:45:00', $timezone)->setTimezone(config('app.timezone')));
        $secondBook = Book::factory()->create();
        BookCopy::factory()->create(['book_id' => $secondBook->id, 'status' => 'available']);
        $second = $service->approve($service->reserve($this->makeMember(), $secondBook, $timezone), $admin);

        $expectedStoredDeadline = $expectedLocalDeadline->copy()->setTimezone(config('app.timezone'));
        $this->assertSame($expectedStoredDeadline->format('Y-m-d H:i:s'), $first->pickup_deadline->format('Y-m-d H:i:s'));
        $this->assertSame($expectedStoredDeadline->format('Y-m-d H:i:s'), $second->pickup_deadline->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-30 20:00', $first->pickupDeadlineForRequester()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-30 20:00', $second->pickupDeadlineForRequester()->format('Y-m-d H:i'));
    }

    public function test_approved_requests_join_the_queue_in_fifo_order_when_no_copies_are_free(): void
    {
        $book = Book::factory()->create(); // zero copies -> queue path
        $service = app(ReservationService::class);
        $admin = User::factory()->admin()->create();

        $first = $service->approve($service->reserve($this->makeMember(), $book), $admin);
        $second = $service->approve($service->reserve($this->makeMember(), $book), $admin);
        $third = $service->approve($service->reserve($this->makeMember(), $book), $admin);

        $this->assertSame([1, 2, 3], [$first->queue_position, $second->queue_position, $third->queue_position]);
        $this->assertSame('waiting', $first->status);
    }

    public function test_approval_order_cannot_put_a_later_request_ahead_of_an_earlier_request(): void
    {
        $book = Book::factory()->create();
        $service = app(ReservationService::class);
        $admin = User::factory()->admin()->create();
        $first = $service->reserve($this->makeMember(), $book);
        $second = $service->reserve($this->makeMember(), $book);

        try {
            $service->approve($second, $admin);
            $this->fail('A later request must not be approved before an earlier pending request.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('earlier reservation requests', $exception->getMessage());
        }

        $first = $service->approve($first, $admin);
        $second = $service->approve($second, $admin);

        $this->assertSame([1, 2], [$first->queue_position, $second->queue_position]);
    }

    public function test_admin_pending_list_keeps_requests_in_submission_order_without_request_numbers(): void
    {
        $book = Book::factory()->create();
        $service = app(ReservationService::class);
        $first = $service->reserve($this->makeMember(), $book);
        $second = $service->reserve($this->makeMember(), $book);

        $view = app(AdminReservationController::class)->index(
            Request::create('/admin/reservations?status=pending', 'GET'),
        );
        $reservations = $view->getData()['reservations']->items();

        $this->assertSame([$first->id, $second->id], array_map(fn ($reservation) => $reservation->id, $reservations));
        $this->assertFalse(isset($reservations[0]->request_order));
    }

    public function test_admin_reservation_member_name_links_to_member_profile(): void
    {
        $member = $this->makeMember();
        $book = Book::factory()->create();
        app(ReservationService::class)->reserve($member, $book);

        $view = app(AdminReservationController::class)->index(
            Request::create('/admin/reservations?status=pending', 'GET'),
        );
        Auth::setUser(User::factory()->admin()->create());
        View::share('errors', new ViewErrorBag);
        $html = $view->render();

        $this->assertStringContainsString(route('admin.members.show', $member), $html);
        $this->assertStringContainsString($member->name, $html);
    }

    public function test_opening_reservations_expires_requests_past_their_closing_deadline(): void
    {
        Notification::fake();
        $member = $this->makeMember();
        $reservation = Reservation::create([
            'book_id' => Book::factory()->create()->id,
            'user_id' => $member->id,
            'request_timezone' => 'Asia/Dhaka',
            'status' => 'pending',
            'approval_deadline_at' => now()->subMinute(),
        ]);

        $request = Request::create('/member/reservations');
        $request->setUserResolver(fn () => $member);

        app(MemberReservationController::class)->index($request);

        $this->assertSame('rejected', $reservation->fresh()->status);
        $this->assertNotNull($reservation->fresh()->decided_at);
        Notification::assertSentTo($member, ReservationDecidedNotification::class);
    }

    public function test_a_fourth_approval_is_rejected_once_the_queue_is_full(): void
    {
        $book = Book::factory()->create();
        $service = app(ReservationService::class);
        $admin = User::factory()->admin()->create();

        foreach (range(1, 3) as $i) {
            $service->approve($service->reserve($this->makeMember(), $book), $admin);
        }

        $fourth = $service->reserve($this->makeMember(), $book); // request itself is fine

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('queue for this title is full');

        $service->approve($fourth, $admin); // ...but it can't be approved while the queue is full
    }

    public function test_a_member_cannot_request_the_same_title_twice(): void
    {
        $book = Book::factory()->create();
        $member = $this->makeMember();
        $service = app(ReservationService::class);

        $service->reserve($member, $book);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already have a reservation');

        $service->reserve($member, $book);
    }

    public function test_reservation_limits_match_basic_standard_and_premium_tiers(): void
    {
        $service = app(ReservationService::class);

        foreach (['Basic' => 2, 'Standard' => 5, 'Premium' => 10] as $tierName => $limit) {
            $member = $this->makeMember($tierName, $limit);

            for ($reservationNumber = 0; $reservationNumber < $limit; $reservationNumber++) {
                $service->reserve($member, Book::factory()->create());
            }

            try {
                $service->reserve($member, Book::factory()->create());
                $this->fail("A {$tierName} member must not reserve more than {$limit} books.");
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString(
                    "Your {$tierName} membership allows up to {$limit} books",
                    $exception->getMessage(),
                );
            }
        }
    }

    public function test_catalog_reports_the_basic_membership_limit_when_capacity_is_full(): void
    {
        $member = $this->makeMember();
        $reservationService = app(ReservationService::class);
        $reservationService->reserve($member, Book::factory()->create());
        $reservationService->reserve($member, Book::factory()->create());

        $request = Request::create('/catalog');
        $request->setUserResolver(fn () => $member);
        $view = app(CatalogController::class)->show($request, Book::factory()->create());
        Auth::setUser($member);
        View::share('errors', new ViewErrorBag);
        $html = $view->render();

        $this->assertSame('Basic', $view->getData()['currentMembershipTierName']);
        $this->assertSame(2, $view->getData()['currentBorrowLimit']);
        $this->assertSame(2, $view->getData()['currentBookCommitments']);
        $this->assertTrue($view->getData()['hasActiveMembership']);
        $this->assertStringContainsString('Your <strong>Basic</strong> membership allows up to', $html);
        $this->assertStringNotContainsString('Reserve This Book', $html);
    }

    public function test_live_reservations_consume_capacity_and_approval_rechecks_the_tier_limit(): void
    {
        Notification::fake();
        $member = $this->makeMember();
        $admin = User::factory()->admin()->create();
        $issueService = app(IssueBookService::class);
        $reservationService = app(ReservationService::class);

        $firstCopy = BookCopy::factory()->create([
            'book_id' => Book::factory()->create()->id,
            'status' => 'available',
        ]);
        $issueService->issue($member, $firstCopy, $admin);

        $reservedBook = Book::factory()->create();
        BookCopy::factory()->create(['book_id' => $reservedBook->id, 'status' => 'available']);
        $reservation = $reservationService->reserve($member, $reservedBook);
        $approved = $reservationService->approve($reservation, $admin);

        $this->assertSame('ready', $approved->status);

        try {
            $reservationService->reserve($member, Book::factory()->create());
            $this->fail('A ready reservation must continue to consume one membership book slot.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Your Basic membership allows up to 2 books', $exception->getMessage());
        }

        $secondCopy = BookCopy::factory()->create([
            'book_id' => Book::factory()->create()->id,
            'status' => 'available',
        ]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("This member's Basic membership allows up to 2 books");
        $issueService->issue($member, $secondCopy, $admin);
    }

    public function test_held_reservation_can_be_issued_when_the_member_is_at_the_tier_limit(): void
    {
        Notification::fake();
        $member = $this->makeMember();
        $admin = User::factory()->admin()->create();
        $issueService = app(IssueBookService::class);
        $reservationService = app(ReservationService::class);

        $firstCopy = BookCopy::factory()->create([
            'book_id' => Book::factory()->create()->id,
            'status' => 'available',
        ]);
        $issueService->issue($member, $firstCopy, $admin);

        $reservedBook = Book::factory()->create();
        $reservedCopy = BookCopy::factory()->create(['book_id' => $reservedBook->id, 'status' => 'available']);
        $reservation = $reservationService->approve(
            $reservationService->reserve($member, $reservedBook),
            $admin,
        );

        $loan = $reservationService->fulfil($reservation, $admin);

        $this->assertSame('active', $loan->status);
        $this->assertSame('fulfilled', $reservation->fresh()->status);
        $this->assertSame('on_loan', $reservedCopy->fresh()->status);
    }

    public function test_pending_requests_are_rejected_at_closing_and_the_member_is_notified(): void
    {
        Notification::fake();
        $book = Book::factory()->create();
        $member = $this->makeMember();
        $service = app(ReservationService::class);
        $this->travelTo(now(config('app.timezone'))->setTime(19, 30));
        $pending = $service->reserve($member, $book);
        $waiting = Reservation::create([
            'book_id' => $book->id,
            'user_id' => $this->makeMember()->id,
            'status' => 'waiting',
            'queue_position' => 1,
        ]);

        $this->travelTo($pending->approval_deadline_at);
        $this->assertSame(1, $service->rejectUnapprovedRequests());
        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertNull($pending->fresh()->decided_by);
        $this->assertNotNull($pending->fresh()->decided_at);
        $this->assertSame('waiting', $waiting->fresh()->status);
        Notification::assertSentTo($member, ReservationDecidedNotification::class);
    }

    public function test_request_deadline_uses_the_requesters_browser_timezone(): void
    {
        $timezone = 'America/New_York';
        $requestTime = Carbon::parse('2026-12-30 19:30:00', $timezone);
        $this->travelTo($requestTime->copy()->setTimezone(config('app.timezone')));

        $book = Book::factory()->create();
        $member = $this->makeMember();
        $service = app(ReservationService::class);
        $reservation = $service->reserve($member, $book, $timezone);
        $expectedDeadline = Carbon::parse('2026-12-30 20:00:00', $timezone)
            ->setTimezone(config('app.timezone'));

        $this->assertSame(
            $expectedDeadline->format('Y-m-d H:i:s'),
            $reservation->approval_deadline_at->format('Y-m-d H:i:s'),
        );
        $this->assertSame(0, $service->rejectUnapprovedRequests());

        $this->travelTo($expectedDeadline);
        $this->assertSame(1, $service->rejectUnapprovedRequests());
        $this->assertSame('rejected', $reservation->fresh()->status);
    }

    public function test_request_made_after_local_closing_expires_at_the_next_closing_time(): void
    {
        $timezone = 'America/New_York';
        $requestTime = Carbon::parse('2026-12-30 20:05:00', $timezone);
        $this->travelTo($requestTime->copy()->setTimezone(config('app.timezone')));

        $book = Book::factory()->create();
        $reservation = app(ReservationService::class)->reserve($this->makeMember(), $book, $timezone);
        $nextClosing = Carbon::parse('2026-12-31 20:00:00', $timezone)
            ->setTimezone(config('app.timezone'));

        $this->assertSame(
            $nextClosing->format('Y-m-d H:i:s'),
            $reservation->approval_deadline_at->format('Y-m-d H:i:s'),
        );
        $this->assertSame(
            '2026-12-31 20:00',
            $reservation->approvalDeadlineForRequester()->format('Y-m-d H:i'),
        );
        $this->assertSame(0, app(ReservationService::class)->rejectUnapprovedRequests());

        $this->travelTo($nextClosing);
        $this->assertSame(1, app(ReservationService::class)->rejectUnapprovedRequests());
    }

    public function test_admin_cannot_approve_a_request_after_its_local_closing_deadline(): void
    {
        Notification::fake();
        $timezone = 'America/New_York';
        $requestTime = Carbon::parse('2026-12-30 19:30:00', $timezone);
        $this->travelTo($requestTime->copy()->setTimezone(config('app.timezone')));

        $book = Book::factory()->create();
        BookCopy::factory()->create(['book_id' => $book->id, 'status' => 'available']);
        $member = $this->makeMember();
        $admin = User::factory()->admin()->create();
        $service = app(ReservationService::class);
        $reservation = $service->reserve($member, $book, $timezone);

        $this->travelTo(Carbon::parse('2026-12-30 20:00:00', $timezone)
            ->setTimezone(config('app.timezone')));

        $this->assertSame('rejected', $service->approve($reservation, $admin)->status);
        $this->assertSame('available', $book->copies()->firstOrFail()->status);
        Notification::assertSentTo($member, ReservationDecidedNotification::class);
    }

    public function test_approval_requires_an_active_membership(): void
    {
        $book = Book::factory()->create();
        $service = app(ReservationService::class);
        $admin = User::factory()->admin()->create();

        $member = $this->makeMember();
        $reservation = $service->reserve($member, $book);
        $member->activeMembership->update([
            'status' => 'expired',
            'expires_at' => now()->subDay(),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no active membership');

        $service->approve($reservation, $admin);
    }

    public function test_admin_cannot_approve_a_reservation_that_no_longer_fits_after_a_tier_change(): void
    {
        $member = $this->makeMember();
        $admin = User::factory()->admin()->create();
        $issueService = app(IssueBookService::class);
        $reservationService = app(ReservationService::class);
        $reservation = $reservationService->reserve($member, Book::factory()->create());

        $copy = BookCopy::factory()->create([
            'book_id' => Book::factory()->create()->id,
            'status' => 'available',
        ]);
        $issueService->issue($member, $copy, $admin);
        $tier = $member->activeMembership->tier;
        app(AdminMembershipTierController::class)->update(
            Request::create("/admin/membership-tiers/{$tier->id}", 'PUT', [
                'max_books' => 1,
                'loan_period_days' => $tier->loan_period_days,
                'price' => $tier->price,
            ]),
            $tier,
        );
        $this->assertSame(1, $member->fresh()->currentBorrowLimit());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("{$member->name}'s Basic membership allows up to 1 books");

        $reservationService->approve($reservation, $admin);
    }

    public function test_increasing_a_tier_limit_updates_existing_members_reservation_capacity(): void
    {
        $member = $this->makeMember();
        $service = app(ReservationService::class);
        $service->reserve($member, Book::factory()->create());
        $service->reserve($member, Book::factory()->create());

        $tier = $member->activeMembership->tier;
        app(AdminMembershipTierController::class)->update(
            Request::create("/admin/membership-tiers/{$tier->id}", 'PUT', [
                'max_books' => 3,
                'loan_period_days' => $tier->loan_period_days,
                'price' => $tier->price,
            ]),
            $tier,
        );

        $this->assertSame(3, $member->fresh()->currentBorrowLimit());
        $third = $service->reserve($member, Book::factory()->create());

        $this->assertSame('pending', $third->status);
    }

    public function test_returning_a_copy_offers_it_to_the_next_person_in_queue(): void
    {
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create(['book_id' => $book->id, 'status' => 'on_loan']);
        $service = app(ReservationService::class);
        $admin = User::factory()->admin()->create();

        $first = $service->approve($service->reserve($this->makeMember(), $book), $admin);
        $second = $service->approve($service->reserve($this->makeMember(), $book), $admin);

        $offered = $service->offerNextInQueue($book, $copy);

        $this->assertNotNull($offered);
        $this->assertSame($first->id, $offered->id);
        $this->assertSame('ready', $offered->fresh()->status);
        $this->assertSame('reserved', $copy->fresh()->status);
        $this->assertSame(1, $second->fresh()->queue_position);
    }
}

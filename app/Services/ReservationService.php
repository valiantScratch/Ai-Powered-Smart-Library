<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationDecidedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reservation workflow per book title. A member submits a reservation
 * REQUEST from the catalog (status 'pending'); a librarian then approves
 * it - which either holds an available copy for pickup straight away, or
 * places the member in the FIFO waiting queue - or rejects it. Requests
 * still pending at closing are automatically rejected. Queue
 * business rules: max 3 people waiting per title, pickup by the requester's
 * next local 8 PM closing time once a copy is held, and auto-skip to the next
 * person if they miss the cutoff (see App\Console\Commands\ExpireStaleReservations
 * for the auto-skip sweep).
 */
class ReservationService
{
    private const MAX_QUEUE_DEPTH = 3;

    private const CLOSING_HOUR = 20;

    public function __construct(
        private readonly IssueBookService $issueBookService,
        private readonly Notifier $notifier,
    ) {}

    /**
     * Member submits a reservation request. It only becomes part of the
     * actual queue once a librarian approves it. Requests are checked
     * against the member's tier limit; queue-depth rules apply at approval.
     *
     * @throws RuntimeException if the member has no active membership, is at their tier limit, or already has a live reservation for this title.
     */
    public function reserve(User $user, Book $book, ?string $timezone = null): Reservation
    {
        $timezone = $timezone ?: config('app.library_timezone', 'Asia/Dhaka');
        $approvalDeadline = $this->nextClosingTime(now($timezone), $timezone);

        return DB::transaction(function () use ($user, $book, $approvalDeadline, $timezone) {
            $member = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $alreadyActive = Reservation::where('book_id', $book->id)
                ->where('user_id', $member->id)
                ->whereIn('status', Reservation::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->exists();

            if ($alreadyActive) {
                throw new RuntimeException('You already have a reservation request or queue spot for this title.');
            }

            if (! $member->hasActiveMembership()) {
                throw new RuntimeException('You need an active membership to reserve a book.');
            }

            $this->assertReservationCapacity($member);

            return Reservation::create([
                'book_id' => $book->id,
                'user_id' => $member->id,
                'request_timezone' => $timezone,
                'status' => 'pending', // awaits librarian approval; no queue position yet
                'approval_deadline_at' => $approvalDeadline,
            ]);
        });
    }

    /**
     * Librarian approves a pending request. If a copy is on the shelf it
     * is held for the member immediately (status 'ready', pickup cutoff set
     * to their next local closing time); otherwise they join the waiting queue,
     * subject to the max-3 queue-depth rule.
     *
     * @throws RuntimeException if the request isn't pending, the member can't borrow, or the queue is full.
     */
    public function approve(Reservation $reservation, User $approver): Reservation
    {
        $decided = DB::transaction(function () use ($reservation, $approver) {
            $pendingReservation = Reservation::whereKey($reservation->id)->firstOrFail();
            $member = User::whereKey($pendingReservation->user_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($reservation->status !== 'pending') {
                throw new RuntimeException('Only a pending reservation request can be approved.');
            }

            $approvalDeadline = $reservation->approval_deadline_at
                ?? $this->nextClosingTime($reservation->created_at, $reservation->requesterTimezone());

            if (! $reservation->approval_deadline_at) {
                $reservation->update(['approval_deadline_at' => $approvalDeadline]);
            }

            if ($approvalDeadline->lessThanOrEqualTo(now())) {
                $reservation->update([
                    'status' => 'rejected',
                    'decided_by' => null,
                    'decided_at' => now(),
                ]);

                return $reservation;
            }

            $earlierPendingExists = Reservation::pending()
                ->where('book_id', $reservation->book_id)
                ->where(function ($query) use ($reservation) {
                    $query->where('created_at', '<', $reservation->created_at)
                        ->orWhere(function ($query) use ($reservation) {
                            $query->where('created_at', $reservation->created_at)
                                ->where('id', '<', $reservation->id);
                        });
                })
                ->exists();

            if ($earlierPendingExists) {
                throw new RuntimeException('Handle earlier reservation requests for this book first to preserve request order.');
            }

            if (! $member->hasActiveMembership()) {
                throw new RuntimeException("{$member->name} has no active membership, so they cannot reserve books.");
            }

            $this->assertReservationCapacity($member, $reservation, false);

            $reservation->fill([
                'decided_by' => $approver->id,
                'decided_at' => now(),
            ]);

            // Hold an available copy right away if there is one - the point
            // of approving is to get the member a book as soon as possible.
            $availableCopy = $reservation->book->copies()->available()->lockForUpdate()->first();

            if ($availableCopy) {
                $reservation->fill([
                    'status' => 'ready',
                    'notified_at' => now(),
                    'pickup_deadline' => $this->nextClosingTime(
                        now($reservation->requesterTimezone()),
                        $reservation->requesterTimezone(),
                    ),
                    'held_copy_id' => $availableCopy->id,
                ])->save();

                $availableCopy->update(['status' => 'reserved']);

                return $reservation;
            }

            // No copy free: join the waiting queue, enforcing max depth.
            // Lock the live queue rows so two concurrent approvals can't
            // both slip past the max-3 check.
            $queueDepth = Reservation::where('book_id', $reservation->book_id)
                ->whereIn('status', ['waiting', 'ready'])
                ->lockForUpdate()
                ->count();

            if ($queueDepth >= self::MAX_QUEUE_DEPTH) {
                throw new RuntimeException('The queue for this title is full (max 3 members). Approve this request once a slot frees up, or reject it.');
            }

            $reservation->fill([
                'status' => 'waiting',
            ])->save();
            $this->resequenceQueue($reservation->book);

            return $reservation->fresh();
        });

        $this->notifyOfDecision($decided);

        return $decided;
    }

    /** Librarian declines a pending request. */
    public function reject(Reservation $reservation, User $decider): Reservation
    {
        $rejected = DB::transaction(function () use ($reservation, $decider) {
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($reservation->status !== 'pending') {
                throw new RuntimeException('Only a pending reservation request can be rejected.');
            }

            $reservation->update([
                'status' => 'rejected',
                'decided_by' => $decider->id,
                'decided_at' => now(),
            ]);

            return $reservation;
        });

        $this->notifyOfDecision($rejected);

        return $rejected;
    }

    /**
     * Automatically reject requests after each requester's local closing time.
     * Returns only after each decision is committed, then notifies the member.
     */
    public function rejectUnapprovedRequests(): int
    {
        $pendingIds = Reservation::pending()
            ->where(function ($query) {
                $query->whereNull('approval_deadline_at')
                    ->orWhere('approval_deadline_at', '<=', now());
            })
            ->pluck('id');
        $rejectedCount = 0;

        foreach ($pendingIds as $reservationId) {
            $rejected = DB::transaction(function () use ($reservationId) {
                $reservation = Reservation::whereKey($reservationId)->lockForUpdate()->first();

                if (! $reservation || $reservation->status !== 'pending') {
                    return null;
                }

                $deadline = $reservation->approval_deadline_at
                    ?? $this->nextClosingTime($reservation->created_at, $reservation->requesterTimezone());

                if (! $reservation->approval_deadline_at) {
                    $reservation->update(['approval_deadline_at' => $deadline]);
                }

                if ($deadline->isFuture()) {
                    return null;
                }

                $reservation->update([
                    'status' => 'rejected',
                    'decided_by' => null,
                    'decided_at' => now(),
                ]);

                return $reservation;
            });

            if ($rejected) {
                $this->notifyOfDecision($rejected);
                $rejectedCount++;
            }
        }

        return $rejectedCount;
    }

    private function nextClosingTime(Carbon $time, string $timezone): Carbon
    {
        $localTime = $time->copy()->setTimezone($timezone);
        $deadline = $localTime->copy()->setTime(self::CLOSING_HOUR, 0, 0);

        if ($localTime->greaterThanOrEqualTo($deadline)) {
            $deadline->addDay();
        }

        return $deadline->setTimezone(config('app.timezone'));
    }

    private function assertReservationCapacity(
        User $member,
        ?Reservation $reservation = null,
        bool $memberInitiated = true,
    ): void {
        $limit = $member->currentBorrowLimit();
        $commitmentCount = $member->currentBookCommitmentCount($reservation?->id);

        if ($commitmentCount < $limit) {
            return;
        }

        $tierName = $member->activeMembership->tier->name;
        $subject = $memberInitiated ? 'Your' : "{$member->name}'s";
        $counted = $memberInitiated
            ? "You currently have {$commitmentCount} active loans or reservations."
            : "{$member->name} currently has {$commitmentCount} active loans or reservations.";

        throw new RuntimeException(
            "{$subject} {$tierName} membership allows up to {$limit} books at a time. {$counted}",
        );
    }

    /**
     * Emails the member the outcome immediately.
     *
     * The 'ready' case is logged as `reservation_ready`, the same type the
     * nightly SendReservationReadyAlerts command uses, so that sweep's
     * duplicate guard sees this send and does not email the member a second
     * time about the same hold.
     */
    private function notifyOfDecision(Reservation $reservation): void
    {
        $this->notifier->send(
            $reservation->user,
            new ReservationDecidedNotification($reservation),
            $reservation->status === 'ready' ? 'reservation_ready' : 'reservation_'.$reservation->status,
            $reservation,
            ['status' => $reservation->status],
        );
    }

    /**
     * Called whenever a copy of a title becomes free (a loan is returned,
     * or a previous reservation hold expires/gets cancelled). Hands the
     * copy to the person at the front of the waiting line, if there is
     * one, and sets their pickup cutoff to the next local 8 PM. Returns null (and
     * leaves the copy untouched) if nobody is waiting.
     */
    public function offerNextInQueue(Book $book, BookCopy $copy): ?Reservation
    {
        return DB::transaction(function () use ($book, $copy) {
            $next = Reservation::where('book_id', $book->id)
                ->waiting()
                ->orderBy('queue_position')
                ->lockForUpdate()
                ->first();

            if (! $next) {
                return null;
            }

            $next->update([
                'status' => 'ready',
                'notified_at' => now(),
                'pickup_deadline' => $this->nextClosingTime(
                    now($next->requesterTimezone()),
                    $next->requesterTimezone(),
                ),
                'held_copy_id' => $copy->id,
            ]);

            $copy->update(['status' => 'reserved']);
            $this->resequenceQueue($book);

            return $next;
        });
    }

    /** Staff hands over a held copy once the member shows up to collect it. */
    public function fulfil(Reservation $reservation, User $issuedBy): Loan
    {
        return DB::transaction(function () use ($reservation, $issuedBy) {
            if ($reservation->status !== 'ready' || ! $reservation->heldCopy) {
                throw new RuntimeException('This reservation does not have a copy ready for pickup.');
            }

            $loan = $this->issueBookService->issueHeldCopy($reservation->user, $reservation->heldCopy, $issuedBy, $reservation);

            $reservation->update(['status' => 'fulfilled']);

            return $loan;
        });
    }

    /**
     * Sweeps 'ready' reservations whose requester-local closing cutoff has passed:
     * expires the reservation, releases the held copy to the next person in
     * line (auto-skip), and keeps queue positions contiguous. Intended to
     * run frequently via the scheduled command (every 15 minutes), so an
     * expired hold can be offered to the next requester promptly.
     */
    public function expireStalePickups(): int
    {
        $expired = Reservation::pastPickupDeadline()->get();

        foreach ($expired as $reservation) {
            DB::transaction(function () use ($reservation) {
                $book = $reservation->book;
                $heldCopy = $reservation->heldCopy;

                $reservation->update(['status' => 'expired']);

                if ($heldCopy) {
                    $this->offerNextInQueue($book, $heldCopy)
                        ?? $heldCopy->update(['status' => 'available']);
                }

                $this->resequenceQueue($book);
            });
        }

        return $expired->count();
    }

    /**
     * Cancels a pending/waiting/ready reservation (member self-service or
     * staff). If a copy was being held, it's offered to the next person.
     */
    public function cancel(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            $heldCopy = $reservation->heldCopy;

            $reservation->update(['status' => 'cancelled']);

            if ($heldCopy) {
                $this->offerNextInQueue($reservation->book, $heldCopy)
                    ?? $heldCopy->update(['status' => 'available']);
            }

            $this->resequenceQueue($reservation->book);
        });
    }

    /** Re-numbers the remaining 'waiting' reservations for a title to stay contiguous (1, 2, 3, ...) after a slot opens up. */
    private function resequenceQueue(Book $book): void
    {
        Reservation::where('book_id', $book->id)
            ->waiting()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->values()
            ->each(fn (Reservation $reservation, int $index) => $reservation->update(['queue_position' => $index + 1]));
    }
}

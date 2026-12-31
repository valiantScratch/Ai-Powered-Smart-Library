<?php

namespace App\Services;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\BookIssuedNotification;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Handles the "Book Issue" half of circulation: turns a copy into an
 * active Loan, after checking every borrowing rule from the spec (active
 * membership, membership limit across loans and live reservations, copy actually
 * available/held for this member).
 */
class IssueBookService
{
    public function __construct(private readonly Notifier $notifier) {}

    /**
     * @throws RuntimeException when the member is not eligible to borrow, or the copy isn't available.
     */
    public function issue(User $member, BookCopy $copy, User $issuedBy): Loan
    {
        return $this->createLoan($member, $copy, $issuedBy, 'available');
    }

    /**
     * Issues a copy that is already being HELD for this specific member
     * via a fulfilled reservation (status = 'reserved', not 'available').
     * Used by ReservationService::fulfil() at pickup time - membership and
     * borrow-limit rules still apply even though the copy was pre-held.
     *
     * @throws RuntimeException when the member is not eligible to borrow, or the copy isn't held for them.
     */
    public function issueHeldCopy(User $member, BookCopy $copy, User $issuedBy, Reservation $reservation): Loan
    {
        return $this->createLoan($member, $copy, $issuedBy, 'reserved', $reservation->id);
    }

    private function createLoan(
        User $member,
        BookCopy $copy,
        User $issuedBy,
        string $requiredStatus,
        ?int $reservationId = null,
    ): Loan
    {
        $loan = DB::transaction(function () use ($member, $copy, $issuedBy, $requiredStatus, $reservationId) {
            $member = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $this->assertCanBorrow($member, $reservationId);

            // Lock the copy row so two concurrent issue attempts for the
            // same last remaining copy can't both succeed.
            $lockedCopy = BookCopy::where('id', $copy->id)->lockForUpdate()->firstOrFail();

            if ($lockedCopy->status !== $requiredStatus) {
                throw new RuntimeException(
                    $requiredStatus === 'available'
                        ? 'This copy is no longer available.'
                        : 'This copy is not currently being held.'
                );
            }

            $tier = $member->activeMembership->tier;

            $loan = Loan::create([
                'book_copy_id' => $lockedCopy->id,
                'user_id' => $member->id,
                'issued_by' => $issuedBy->id,
                'issued_at' => now()->toDateString(),
                'due_at' => now()->addDays($tier->loan_period_days)->toDateString(),
                'status' => 'active',
            ]);

            $lockedCopy->update(['status' => 'on_loan']);

            return $loan;
        });

        // Emailed AFTER the commit, and never inside it: a member must not
        // be told about a loan that then rolls back. Notifier swallows and
        // logs mail failures, so a dead SMTP server cannot stop the desk
        // handing out books.
        $this->notifier->send(
            $member,
            new BookIssuedNotification($loan),
            'book_issued',
            $loan,
            ['due_at' => $loan->due_at->toDateString()],
        );

        return $loan;
    }

    /**
     * @throws RuntimeException with a human-readable reason the member can't currently borrow.
     */
    public function assertCanBorrow(User $member, ?int $reservationId = null): void
    {
        if (! $member->hasActiveMembership()) {
            throw new RuntimeException('This member does not have an active membership.');
        }

        $limit = $member->currentBorrowLimit();
        $commitmentCount = $member->currentBookCommitmentCount($reservationId);

        if ($commitmentCount >= $limit) {
            $tierName = $member->activeMembership->tier->name;

            throw new RuntimeException(
                "This member's {$tierName} membership allows up to {$limit} books at a time; they have reached their borrowing limit ({$commitmentCount} active loans or reservations).",
            );
        }
    }
}

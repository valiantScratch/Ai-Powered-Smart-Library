<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use App\Notifications\BookReturnedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Handles the "Book Return" half of circulation: closes out the loan,
 * finalizes any overdue fine and frees the copy - either straight back to
 * 'available' or held for the next person in that title's
 * reservation queue.
 */
class ReturnBookService
{
    public function __construct(
        private readonly FineCalculator $fineCalculator,
        private readonly ReservationService $reservations,
        private readonly Notifier $notifier,
    ) {}

    public function return(Loan $loan, User $receivedBy): Loan
    {
        $fine = null;

        $returned = DB::transaction(function () use ($loan, $receivedBy, &$fine) {
            $returnDate = Carbon::today();
            $daysLate = $returnDate->greaterThan($loan->due_at) ? (int) $loan->due_at->diffInDays($returnDate) : 0;

            $loan->update([
                'returned_at' => $returnDate->toDateString(),
                'received_by' => $receivedBy->id,
                'status' => 'returned',
            ]);

            if ($daysLate > 0) {
                $fine = $this->finalizeFine($loan, $daysLate);
            }

            // Give the book to the next person waiting in the reservation
            // queue for this title, if any; otherwise it just goes back on the shelf.
            $book = $loan->bookCopy->book;
            $this->reservations->offerNextInQueue($book, $loan->bookCopy)
                ?? $loan->bookCopy->update(['status' => 'available']);

            return $loan->fresh();
        });

        // After the commit: the member's receipt, and - when the return was
        // late - the announcement of the fine that was just raised. A fine
        // should never be something a member only discovers by chance.
        $this->notifier->send(
            $loan->user,
            new BookReturnedNotification($returned, $fine),
            'book_returned',
            $returned,
            $fine ? ['fine' => (float) $fine->amount, 'days_late' => $fine->days_late] : [],
        );

        if ($fine) {
            // This email already stated the fine, so stop the nightly
            // fine-notice command from emailing the same charge again.
            $this->notifier->markSent($loan->user, 'fine_notice', $fine, [
                'amount' => (float) $fine->amount,
                'days_late' => $fine->days_late,
            ]);
        }

        return $returned;
    }

    /** Creates or updates the loan's fine row with the final, authoritative amount. */
    private function finalizeFine(Loan $loan, int $daysLate): Fine
    {
        return Fine::updateOrCreate(
            ['loan_id' => $loan->id],
            [
                'user_id' => $loan->user_id,
                'days_late' => $daysLate,
                'amount' => $this->fineCalculator->calculate($daysLate),
                'status' => 'unpaid',
            ]
        );
    }
}

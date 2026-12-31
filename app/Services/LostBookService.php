<?php

namespace App\Services;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\User;
use App\Notifications\LostBookResolutionNotification;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Handles the Lost Book Management module: reporting a copy lost against
 * an active loan, then resolving the case one of two ways per the
 * business rule - the member either replaces the book (we create a fresh
 * physical copy for the same title) or pays market price + 20% processing
 * charge.
 */
class LostBookService
{
    private const PROCESSING_CHARGE_RATE = 0.20;

    public function __construct(private readonly Notifier $notifier) {}

    public function report(Loan $loan, User $reportedBy): LostBook
    {
        return DB::transaction(function () use ($loan, $reportedBy) {
            if ($loan->status !== 'active') {
                throw new RuntimeException('Only an active (currently borrowed) loan can be reported lost.');
            }

            $lostBook = LostBook::create([
                'loan_id' => $loan->id,
                'book_copy_id' => $loan->book_copy_id,
                'user_id' => $loan->user_id,
                'status' => 'reported',
                'reported_by' => $reportedBy->id,
            ]);

            $loan->update(['status' => 'lost']);
            $loan->bookCopy->update(['status' => 'lost']);

            return $lostBook;
        });
    }

    /** Member replaces the lost copy: we mint a brand-new physical copy for the same title to restore stock. */
    public function resolveWithReplacement(LostBook $lostBook): LostBook
    {
        $resolved = DB::transaction(function () use ($lostBook) {
            $book = $lostBook->bookCopy->book;
            $nextNumber = $book->copies()->count() + 1;

            $replacement = BookCopy::create([
                'book_id' => $book->id,
                'copy_code' => BookCopy::formatCopyCode($book->isbn, $nextNumber),
                'status' => 'available',
            ]);

            $lostBook->update([
                'resolution_type' => 'replacement',
                'replacement_copy_id' => $replacement->id,
                'status' => 'resolved',
                'resolved_at' => now(),
            ]);

            return $lostBook->fresh();
        });

        $this->notifier->send(
            $resolved->user,
            new LostBookResolutionNotification($resolved),
            'lost_book_resolved',
            $resolved,
            ['resolution' => 'replacement'],
        );

        return $resolved;
    }

    /**
     * Member settles in cash instead of replacing the physical book: the
     * librarian raises the charge (market price + 20% processing charge)
     * and the case moves to `awaiting_payment`.
     *
     * It does NOT become `resolved` here - all money is taken online, so
     * the case is only closed by PaymentService once the member has
     * actually paid the charge through the gateway.
     */
    public function chargeForPayment(LostBook $lostBook): LostBook
    {
        $marketPrice = (float) $lostBook->bookCopy->book->market_price;
        $processingCharge = round($marketPrice * self::PROCESSING_CHARGE_RATE, 2);

        $lostBook->update([
            'resolution_type' => 'payment',
            'market_price_snapshot' => $marketPrice,
            'processing_charge' => $processingCharge,
            'total_payable' => $marketPrice + $processingCharge,
            'status' => 'awaiting_payment',
            'charged_at' => now(),
        ]);

        $charged = $lostBook->fresh();

        // Money the member owes but has seen no screen about - the email is
        // how they find out at all.
        $this->notifier->send(
            $charged->user,
            new LostBookResolutionNotification($charged),
            'lost_book_charged',
            $charged,
            ['total_payable' => (float) $charged->total_payable],
        );

        return $charged;
    }
}

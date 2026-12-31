<?php

namespace App\Observers;

use App\Models\LostBook;
use App\Services\AuditLogger;

class LostBookObserver
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function created(LostBook $lostBook): void
    {
        $this->auditLogger->log('lost_book.reported', $lostBook, "Copy #{$lostBook->book_copy_id} reported lost by user #{$lostBook->user_id}.");
    }

    public function updated(LostBook $lostBook): void
    {
        if (! $lostBook->wasChanged('status')) {
            return;
        }

        match ($lostBook->status) {
            'awaiting_payment' => $this->auditLogger->log(
                'lost_book.charged',
                $lostBook,
                'Replacement charge of '.number_format((float) $lostBook->total_payable, 2)
                ." Tk raised against user #{$lostBook->user_id}, awaiting online payment."
            ),
            'resolved' => $this->auditLogger->log(
                'lost_book.resolved',
                $lostBook,
                "Case resolved via {$lostBook->resolution_type} for user #{$lostBook->user_id}."
            ),
            default => null,
        };
    }
}

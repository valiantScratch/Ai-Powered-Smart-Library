<?php

namespace App\Observers;

use App\Models\Loan;
use App\Services\AuditLogger;

/** Automatically records issue/return/status events to the audit trail. */
class LoanObserver
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function created(Loan $loan): void
    {
        $this->auditLogger->log('book.issued', $loan, "Copy #{$loan->book_copy_id} issued to user #{$loan->user_id}.");
    }

    public function updated(Loan $loan): void
    {
        if ($loan->wasChanged('status') && $loan->status === 'returned') {
            $this->auditLogger->log('book.returned', $loan, "Copy #{$loan->book_copy_id} returned by user #{$loan->user_id}.");
        }

        if ($loan->wasChanged('status') && $loan->status === 'lost') {
            $this->auditLogger->log('book.reported_lost', $loan, "Copy #{$loan->book_copy_id} reported lost by user #{$loan->user_id}.");
        }
    }
}

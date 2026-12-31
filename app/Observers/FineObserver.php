<?php

namespace App\Observers;

use App\Models\Fine;
use App\Services\AuditLogger;

class FineObserver
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function created(Fine $fine): void
    {
        $this->auditLogger->log('fine.charged', $fine, "{$fine->amount} Tk fine charged to user #{$fine->user_id} ({$fine->days_late} days late).");
    }

    public function updated(Fine $fine): void
    {
        if (! $fine->wasChanged('status')) {
            return;
        }

        if ($fine->status === 'paid') {
            $this->auditLogger->log('fine.paid', $fine, "{$fine->amount} Tk fine paid online by user #{$fine->user_id}.");
        } elseif ($fine->status === 'waived') {
            $this->auditLogger->log(
                'fine.waived',
                $fine,
                "Fine #{$fine->id} of {$fine->amount} Tk waived for user #{$fine->user_id} by admin #{$fine->waived_by}. Reason: {$fine->notes}"
            );
        }
    }
}

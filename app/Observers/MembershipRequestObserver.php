<?php

namespace App\Observers;

use App\Models\MembershipRequest;
use App\Services\AuditLogger;

class MembershipRequestObserver
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function created(MembershipRequest $request): void
    {
        $this->auditLogger->log('membership.upgrade_requested', $request, "User #{$request->user_id} requested the {$request->tier->name} plan ({$request->fee_amount} Tk payable at the desk).");
    }

    public function updated(MembershipRequest $request): void
    {
        if (! $request->wasChanged('status')) {
            return;
        }

        match ($request->status) {
            'approved' => $this->auditLogger->log('membership.upgrade_approved', $request, "Payment received; user #{$request->user_id} activated on the {$request->tier->name} plan."),
            'rejected' => $this->auditLogger->log('membership.upgrade_rejected', $request, "Plan request from user #{$request->user_id} rejected."),
            'cancelled' => $this->auditLogger->log('membership.upgrade_cancelled', $request, "User #{$request->user_id} withdrew their {$request->tier->name} plan request."),
            default => null,
        };
    }
}

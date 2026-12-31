<?php

namespace App\Observers;

use App\Models\Reservation;
use App\Services\AuditLogger;

class ReservationObserver
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function created(Reservation $reservation): void
    {
        $this->auditLogger->log('reservation.requested', $reservation, "User #{$reservation->user_id} requested a reservation for book #{$reservation->book_id} (awaiting approval).");
    }

    public function updated(Reservation $reservation): void
    {
        if (! $reservation->wasChanged('status')) {
            return;
        }

        match ($reservation->status) {
            'waiting' => $this->auditLogger->log('reservation.approved', $reservation, "Request approved; user #{$reservation->user_id} joined the queue at position {$reservation->queue_position}."),
            'ready' => $this->auditLogger->log('reservation.ready', $reservation, "Copy held for user #{$reservation->user_id}, pickup deadline {$reservation->pickup_deadline}."),
            'rejected' => $this->auditLogger->log(
                'reservation.rejected',
                $reservation,
                $reservation->decided_by === null
                    ? "Request from user #{$reservation->user_id} automatically rejected at library closing."
                    : "Request from user #{$reservation->user_id} rejected by librarian #{$reservation->decided_by}."
            ),
            'fulfilled' => $this->auditLogger->log('reservation.fulfilled', $reservation, "User #{$reservation->user_id} picked up their reserved copy."),
            'expired' => $this->auditLogger->log('reservation.expired', $reservation, "User #{$reservation->user_id} missed the pickup window; auto-skipped."),
            'cancelled' => $this->auditLogger->log('reservation.cancelled', $reservation, "Reservation for user #{$reservation->user_id} cancelled."),
            default => null,
        };
    }
}

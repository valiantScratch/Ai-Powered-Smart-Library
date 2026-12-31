<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One member's place in the FIFO reservation queue for a book title.
 * See App\Services\ReservationService for queue-depth enforcement and the
 * local closing-time pickup/auto-skip mechanics.
 */
class Reservation extends Model
{
    protected $fillable = [
        'book_id',
        'user_id',
        'request_timezone',
        'queue_position',
        'status',
        'approval_deadline_at',
        'notified_at',
        'pickup_deadline',
        'held_copy_id',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'notified_at' => 'datetime',
            'approval_deadline_at' => 'datetime',
            'pickup_deadline' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** Statuses that count as "this member currently has a live reservation for this title". */
    public const ACTIVE_STATUSES = ['pending', 'waiting', 'ready'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function heldCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'held_copy_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function requesterTimezone(): string
    {
        return $this->request_timezone ?: config('app.library_timezone', 'Asia/Dhaka');
    }

    public function approvalDeadlineForRequester(): ?Carbon
    {
        return $this->approval_deadline_at?->copy()->setTimezone($this->requesterTimezone());
    }

    public function pickupDeadlineForRequester(): ?Carbon
    {
        return $this->pickup_deadline?->copy()->setTimezone($this->requesterTimezone());
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', 'waiting');
    }

    public function scopeReady(Builder $query): Builder
    {
        return $query->where('status', 'ready');
    }

    /** 'ready' holds past their pickup cutoff that haven't been swept yet. */
    public function scopePastPickupDeadline(Builder $query): Builder
    {
        return $query->where('status', 'ready')->where('pickup_deadline', '<=', now());
    }
}

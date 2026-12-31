<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Carbon;

/**
 * One Book Issue & Return transaction for a single physical copy. This is
 * a historical ledger row (never soft-deleted) that fines and the audit log
 * hang off of.
 */
class Loan extends Model
{
    protected $fillable = [
        'book_copy_id',
        'user_id',
        'issued_by',
        'received_by',
        'issued_at',
        'due_at',
        'returned_at',
        'handover_requested_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'due_at' => 'date',
            'returned_at' => 'date',
            'handover_requested_at' => 'datetime',
        ];
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function book(): HasOneThrough
    {
        return $this->hasOneThrough(Book::class, BookCopy::class, 'id', 'id', 'book_copy_id', 'book_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function lostBook(): HasOne
    {
        return $this->hasOne(LostBook::class);
    }

    /** Still out and past its due date. */
    public function isOverdue(): bool
    {
        return $this->returned_at === null && $this->due_at->isPast();
    }

    /**
     * Days late, measured against "today" if still out, or against the day
     * it was actually returned if it has been returned. Used by
     * App\Services\FineCalculator.
     */
    public function daysLate(): int
    {
        $comparisonDate = $this->returned_at ?? Carbon::today();

        if ($comparisonDate->lessThanOrEqualTo($this->due_at)) {
            return 0;
        }

        return (int) $this->due_at->diffInDays($comparisonDate);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A lost-book case opened against a loan. See App\Services\LostBookService
 * for the replacement-vs-payment resolution logic that fills in the
 * pricing/resolution columns on this model.
 */
class LostBook extends Model
{
    protected $fillable = [
        'loan_id',
        'book_copy_id',
        'user_id',
        'resolution_type',
        'market_price_snapshot',
        'processing_charge',
        'total_payable',
        'replacement_copy_id',
        'status',
        'reported_by',
        'resolved_at',
        'charged_at',
    ];

    protected function casts(): array
    {
        return [
            'market_price_snapshot' => 'decimal:2',
            'processing_charge' => 'decimal:2',
            'total_payable' => 'decimal:2',
            'resolved_at' => 'datetime',
            'charged_at' => 'datetime',
        ];
    }

    /** Waiting for the member to pay the replacement charge online. */
    public function isAwaitingPayment(): bool
    {
        return $this->status === 'awaiting_payment';
    }

    /** Online transactions attempted against this case. */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replacementCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'replacement_copy_id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}

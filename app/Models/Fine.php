<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A fine ledger row for one overdue loan. The amount is produced by
 * App\Services\FineCalculator, never computed inline in a controller/view.
 *
 * A fine can be unpaid, paid online, or waived by an administrator. Fine
 * changes and waivers remain in the audit log; the ledger row is retained.
 */
class Fine extends Model
{
    protected $fillable = [
        'loan_id',
        'user_id',
        'days_late',
        'amount',
        'status',
        'paid_at',
        'waived_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function waivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /** Online transactions attempted against this fine. */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}

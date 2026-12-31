<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * One online transaction. Every payment in the system - membership
 * subscription, fine, lost-book settlement - is a row here, created in
 * `pending` state before the member is sent to SSLCommerz and flipped to
 * `success`/`failed`/`cancelled` when the gateway reports back.
 *
 * Fulfilment (activating the plan, marking the fine paid, ...) is driven
 * off `purpose` by App\Services\PaymentService - never by the controller.
 */
class Payment extends Model
{
    public const PURPOSE_MEMBERSHIP = 'membership';
    public const PURPOSE_FINE = 'fine';
    public const PURPOSE_LOST_BOOK = 'lost_book';

    protected $fillable = [
        'user_id',
        'purpose',
        'payable_type',
        'payable_id',
        'amount',
        'currency',
        'status',
        'transaction_id',
        'session_key',
        'val_id',
        'bank_tran_id',
        'card_type',
        'failure_reason',
        'gateway_response',
        'meta',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'meta' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * The gateway reference we generate ourselves. Random rather than
     * derived from the id, because the payment-status page is reachable
     * from an unauthenticated gateway callback and a sequential reference
     * would let anyone enumerate other members' transactions.
     */
    public static function newTransactionId(): string
    {
        return 'SL-'.now()->format('ymd').'-'.strtoupper(Str::random(12));
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The Fine or LostBook being settled; null for a membership purchase. */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    // ---------------------------------------------------------------
    // Scopes & state
    // ---------------------------------------------------------------

    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', 'success');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }

    /** Human label for the thing being bought, used on the receipt/history pages. */
    public function description(): string
    {
        return match ($this->purpose) {
            self::PURPOSE_MEMBERSHIP => ($this->meta['tier_name'] ?? 'Membership').' membership plan'
                .' ('.($this->meta['months'] ?? 12).' months)',
            self::PURPOSE_FINE => 'Late-return fine',
            self::PURPOSE_LOST_BOOK => 'Lost book settlement',
            default => 'Library payment',
        };
    }

    /**
     * The page the member started this payment from, and therefore the one
     * they are sent back to once the gateway is done with them.
     *
     * Derived from `purpose` rather than captured from the referer: each
     * purpose is only payable from one screen, and a stored URL that came
     * in off a request header would be an open-redirect waiting to happen.
     */
    public function returnRouteName(): string
    {
        return match ($this->purpose) {
            self::PURPOSE_MEMBERSHIP => 'member.membership.index',
            self::PURPOSE_FINE => 'member.fines.index',
            self::PURPOSE_LOST_BOOK => 'member.lost-books.index',
            default => 'dashboard',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'success' => 'bg-success',
            'failed' => 'bg-danger',
            'cancelled' => 'bg-secondary',
            default => 'bg-warning text-dark',
        };
    }
}

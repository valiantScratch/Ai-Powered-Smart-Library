<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One physical, borrowable copy of a Book title. See the migration
 * comment for why this is a separate table from `books`.
 */
class BookCopy extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'copy_code',
        'status',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /** The loan currently keeping this copy checked out, if any. */
    public function currentLoan(): HasOne
    {
        return $this->hasOne(Loan::class)->whereNull('returned_at');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }

    /**
     * Pure formatting helper (no DB query) for a human-scannable accession
     * code like "9780131103627-0003". Callers are responsible for picking
     * $number (e.g. the book's existing copy count + 1) since the caller
     * often needs to generate several codes in a row without re-querying
     * the count after every insert.
     */
    public static function formatCopyCode(string $isbn, int $number): string
    {
        return $isbn.'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's rating/review of a book. Business rule: only borrowers may
 * review - enforced in App\Policies\ReviewPolicy by checking the member
 * has a loan for this book, not in this model.
 */
class Review extends Model
{
    protected $fillable = [
        'book_id',
        'user_id',
        'loan_id',
        'rating',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }
}

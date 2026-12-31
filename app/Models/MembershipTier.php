<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A borrowing tier (Basic / Standard / Premium). Kept as a database table
 * rather than hardcoded constants so the max_books/loan_period_days limits
 * can be tuned from the admin panel without touching code.
 */
class MembershipTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'max_books',
        'loan_period_days',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'max_books' => 'integer',
            'loan_period_days' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }
}

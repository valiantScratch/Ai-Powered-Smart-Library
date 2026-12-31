<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A user of the system. Two roles share this one table (instead of
 * separate Admin/Member models) because Laravel's Auth system is built
 * around a single authenticatable model, and a role column is by far the
 * simplest way to distinguish "librarian/staff" from "student/borrower"
 * for a project this size.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'student_id',
        'approved_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** Every online transaction this user has attempted - see App\Services\PaymentService. */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * The user's current membership row (most recently started one).
     * Used instead of always filtering by status so we still have
     * something to show even if the daily expiry job hasn't run yet today.
     */
    public function activeMembership(): HasOne
    {
        return $this->hasOne(Membership::class)->latestOfMany('starts_at');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function lostBooks(): HasMany
    {
        return $this->hasMany(LostBook::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function chatbotLogs(): HasMany
    {
        return $this->hasMany(ChatbotLog::class);
    }

    // ---------------------------------------------------------------
    // Role helpers
    // ---------------------------------------------------------------

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    // ---------------------------------------------------------------
    // Business-rule helpers
    // ---------------------------------------------------------------

    /**
     * "Expired members cannot borrow books." True only when there is a
     * membership row that is both marked active AND not yet past its
     * expiry date (the status flag is kept in sync daily by
     * App\Console\Commands\ExpireMemberships, this date check is a
     * same-day safety net in case that hasn't run yet).
     */
    public function hasActiveMembership(): bool
    {
        $membership = $this->activeMembership;

        return $membership !== null
            && $membership->status === 'active'
            && ($membership->expires_at === null || $membership->expires_at->isFuture());
    }

    /** Maximum books this member may have borrowed or reserved at the same time. */
    public function currentBorrowLimit(): int
    {
        return $this->activeMembership?->tier?->max_books ?? 0;
    }

    /** Active loans and live reservations together consume the tier's book limit. */
    public function currentBookCommitmentCount(?int $excludingReservationId = null): int
    {
        $reservations = $this->reservations()->whereIn('status', Reservation::ACTIVE_STATUSES);

        if ($excludingReservationId !== null) {
            $reservations->where('id', '!=', $excludingReservationId);
        }

        return $this->loans()->where('status', 'active')->count() + $reservations->count();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A record of one email the Smart Notification System sent. Written by the
 * scheduled commands in app/Console/Commands/ right after dispatching the
 * matching App\Notifications\* class.
 */
class NotificationLog extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'related_type',
        'related_id',
        'sent_at',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}

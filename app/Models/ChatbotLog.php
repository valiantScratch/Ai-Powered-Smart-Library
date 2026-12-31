<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question-and-answer exchange with the AI Librarian Chatbot. Written by
 * App\Http\Controllers\ChatbotController after App\Services\ChatbotIntentResolver
 * produces a reply.
 */
class ChatbotLog extends Model
{
    protected $fillable = [
        'user_id',
        'message',
        'matched_intent',
        'response',
        'blocks',
    ];

    protected function casts(): array
    {
        return [
            // Structured rendering instructions for the chat widget - see
            // App\Services\ChatbotPresenter. `response` remains the canonical
            // plain-text version of the same answer.
            'blocks' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

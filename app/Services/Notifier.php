<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The one place an email is sent from the application's own activity
 * (issuing a book, approving a reservation, a payment clearing) rather than
 * from a nightly scheduled command.
 *
 * Two rules it exists to enforce:
 *
 * 1. A MAIL FAILURE MUST NOT BREAK THE ACTION. Handing a book to a member
 *    at the desk cannot fail because an SMTP server timed out. Every send
 *    is wrapped: the failure is logged for the admin, the circulation goes
 *    through.
 * 2. EVERY SEND IS RECORDED in notification_logs, so "the member says they
 *    never got it" is answerable - you can see whether we sent it, when,
 *    and whether it errored.
 *
 * Call this AFTER the database transaction that caused the event has
 * committed. Sending inside the transaction risks emailing a member about
 * a loan that then gets rolled back.
 */
class Notifier
{
    /**
     * @param  string  $type  short slug stored in notification_logs (e.g. 'book_issued')
     * @param  Model|null  $related  the loan/reservation/payment the email is about
     * @param  array<string, mixed>  $payload  anything worth keeping for the audit trail
     */
    public function send(
        User $user,
        Notification $notification,
        string $type,
        ?Model $related = null,
        array $payload = [],
    ): bool {
        try {
            $user->notify($notification);
        } catch (Throwable $e) {
            Log::error('Failed to send a notification email', [
                'type' => $type,
                'user' => $user->id,
                'error' => $e->getMessage(),
            ]);

            $this->record($user, $type, $related, $payload + ['failed' => true, 'error' => $e->getMessage()]);

            return false;
        }

        $this->record($user, $type, $related, $payload);

        return true;
    }

    /**
     * Sends only if this exact notification has not gone out before - the
     * guard the scheduled commands need so running twice in a day doesn't
     * email a member the same reminder twice.
     */
    public function sendOnce(
        User $user,
        Notification $notification,
        string $type,
        ?Model $related = null,
        array $payload = [],
    ): bool {
        if ($this->alreadySent($user, $type, $related)) {
            return false;
        }

        return $this->send($user, $notification, $type, $related, $payload);
    }

    /**
     * Records a notification as sent WITHOUT sending anything.
     *
     * For when one email has already told the member what a later scheduled
     * command would tell them again: the return receipt announces the fine
     * it just raised, so the nightly fine notice for that same fine would
     * be a duplicate. Marking it here makes that command's guard skip it.
     *
     * @param  array<string, mixed>  $payload
     */
    public function markSent(User $user, string $type, ?Model $related = null, array $payload = []): void
    {
        $this->record($user, $type, $related, $payload + ['covered_by' => 'an immediate email']);
    }

    public function alreadySent(User $user, string $type, ?Model $related = null): bool
    {
        return NotificationLog::where('user_id', $user->id)
            ->where('type', $type)
            ->when(
                $related,
                fn ($q) => $q->where('related_type', $related->getMorphClass())->where('related_id', $related->getKey()),
                fn ($q) => $q->whereNull('related_id'),
            )
            ->exists();
    }

    /** @param array<string, mixed> $payload */
    private function record(User $user, string $type, ?Model $related, array $payload): void
    {
        try {
            NotificationLog::create([
                'user_id' => $user->id,
                'type' => $type,
                'related_type' => $related?->getMorphClass(),
                'related_id' => $related?->getKey(),
                'sent_at' => now(),
                'payload' => $payload ?: null,
            ]);
        } catch (Throwable $e) {
            // The log is for us, not for the member - never let writing it
            // undo an email that was actually delivered.
            Log::warning('Could not write a notification log row', ['type' => $type, 'error' => $e->getMessage()]);
        }
    }
}

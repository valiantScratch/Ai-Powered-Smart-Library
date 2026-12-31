<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent after an administrator approves a new member account.
 */
class WelcomeNotification extends Notification
{
    public function __construct(private readonly ?string $tierName = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        /** @var User $notifiable */
        $message = (new MailMessage)
            ->subject('Welcome to the Smart University Library')
            ->greeting("Welcome, {$notifiable->name}!")
            ->line('Your library account has been approved and is ready to use.');

        if ($this->tierName) {
            $message->line("You are on the {$this->tierName} plan. You can upgrade any time from the Membership page.");
        }

        return $message
            ->line('You can browse the catalogue, reserve titles, and ask the AI Librarian anything about your account.')
            ->action('Log in to your account', route('login'))
            ->line('We will email you about due dates, overdue books, fines, reservations that are ready to collect, and your membership.');
    }
}

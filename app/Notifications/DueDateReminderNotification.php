<?php

namespace App\Notifications;

use App\Models\Loan;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Due Date Reminder" from the Smart Notification System spec. Sent a
 * couple of days before a loan's due date so the member has time to
 * return or renew. Business rule: notifications go out by email only
 * (no SMS), so via() always returns ['mail'].
 */
class DueDateReminderNotification extends Notification
{
    public function __construct(private readonly Loan $loan) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $book = $this->loan->bookCopy->book;

        return (new MailMessage)
            ->subject("Reminder: \"{$book->title}\" is due soon")
            ->greeting("Hi {$notifiable->name},")
            ->line("Just a reminder that \"{$book->title}\" is due back on {$this->loan->due_at->format('d M Y')}.")
            ->line('Please return it on time to avoid a late fine.')
            ->line('Thank you for using the Smart Library!');
    }
}

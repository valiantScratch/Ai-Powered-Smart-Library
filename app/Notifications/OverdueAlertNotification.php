<?php

namespace App\Notifications;

use App\Models\Loan;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OverdueAlertNotification extends Notification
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
            ->subject("Overdue: \"{$book->title}\"")
            ->greeting("Hi {$notifiable->name},")
            ->line("\"{$book->title}\" was due on {$this->loan->due_at->format('d M Y')} and has not yet been returned.")
            ->line('A late fine is accruing daily - please return the book as soon as possible.')
            ->line('Thank you for using the Smart Library!');
    }
}

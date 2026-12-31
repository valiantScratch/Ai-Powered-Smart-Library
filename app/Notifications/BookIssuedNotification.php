<?php

namespace App\Notifications;

use App\Models\Loan;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent the moment a librarian issues a copy - the member's receipt for the
 * book in their hand, and the first place the due date is written down.
 *
 * Immediate, not scheduled: a reminder two days before the due date is no
 * use to someone who never learned the due date in the first place.
 */
class BookIssuedNotification extends Notification
{
    public function __construct(private readonly Loan $loan) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $book = $this->loan->bookCopy->book;
        $days = (int) $this->loan->issued_at->diffInDays($this->loan->due_at);

        return (new MailMessage)
            ->subject("You borrowed \"{$book->title}\"")
            ->greeting("Hi {$notifiable->name},")
            ->line("\"{$book->title}\" by {$book->author} has been issued to you.")
            ->line("**Due back: {$this->loan->due_at->format('l, d M Y')}** ({$days} days from today).")
            ->line('Late returns are fined 5 Tk/day for the first 3 days, 10 Tk/day up to day 10, and 20 Tk/day after that.')
            ->action('View my books', route('member.loans.index'))
            ->line('We will send you a reminder two days before it is due.');
    }
}

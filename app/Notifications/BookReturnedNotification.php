<?php

namespace App\Notifications;

use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The member's receipt for handing a book back: confirms the loan is
 * closed, and - when the return was late - states the fine that was raised
 * at that moment, with the link to pay it.
 *
 * A member should never learn about a fine from a screen they happened to
 * open; the charge is created during the return, so it is announced here.
 */
class BookReturnedNotification extends Notification
{
    public function __construct(
        private readonly Loan $loan,
        private readonly ?Fine $fine = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $book = $this->loan->bookCopy->book;

        $message = (new MailMessage)
            ->subject("Returned: \"{$book->title}\"")
            ->greeting("Hi {$notifiable->name},")
            ->line("We have received \"{$book->title}\" back. Thank you!");

        if (! $this->fine) {
            return $message
                ->line('It was returned on time. Thank you for bringing it back promptly.')
                ->action('Browse the catalogue', route('catalog.index'));
        }

        return $message
            ->line("It was **{$this->fine->days_late} day(s) late**, so a fine of "
                .number_format((float) $this->fine->amount, 2).' Tk has been added to your account.')
            ->action('Pay this fine online', route('member.fines.index'))
            ->line('Fines are paid online from the My Fines page and cannot be settled at the desk.');
    }
}

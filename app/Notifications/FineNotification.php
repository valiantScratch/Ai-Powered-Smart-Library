<?php

namespace App\Notifications;

use App\Models\Fine;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FineNotification extends Notification
{
    public function __construct(private readonly Fine $fine) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $book = $this->fine->loan->bookCopy->book;

        return (new MailMessage)
            ->subject('A fine has been charged to your account')
            ->greeting("Hi {$notifiable->name},")
            ->line('A fine of '.number_format((float) $this->fine->amount, 2)." Tk has been charged for the late return of \"{$book->title}\" ({$this->fine->days_late} day(s) late).")
            ->action('Pay this fine online', route('member.fines.index'))
            ->line('Fines are paid online from your "My Fines" page. You will not be able to borrow again until it is cleared.')
            ->line('Thank you for using the Smart Library!');
    }
}

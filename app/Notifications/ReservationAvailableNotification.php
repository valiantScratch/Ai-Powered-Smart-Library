<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationAvailableNotification extends Notification
{
    public function __construct(private readonly Reservation $reservation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $book = $this->reservation->book;
        $pickupDeadline = $this->reservation->pickupDeadlineForRequester()?->format('d M Y H:i');

        return (new MailMessage)
            ->subject("Your reserved copy of \"{$book->title}\" is ready!")
            ->greeting("Hi {$notifiable->name},")
            ->line("A copy of \"{$book->title}\" is now being held for you.")
            ->line("Please collect it from the library desk before {$pickupDeadline}.")
            ->line('If you miss the local 8 PM closing cutoff, the copy will automatically be offered to the next member in the queue.')
            ->line('Thank you for using the Smart Library!');
    }
}

<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when a reservation request is approved/rejected by a librarian or
 * automatically rejected at the library's closing time.
 *
 * The "ready for pickup" case is the urgent one: the member has until their
 * next local closing time before the copy passes to the next person, so waiting for the
 * nightly reservation sweep to tell them could burn most of that window.
 * (That sweep still exists as a safety net; see ReservationAvailable-
 * Notification and the notifier's duplicate guard.)
 */
class ReservationDecidedNotification extends Notification
{
    public function __construct(private readonly Reservation $reservation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->reservation->book->title;

        $message = (new MailMessage)->greeting("Hi {$notifiable->name},");

        if ($this->reservation->status === 'rejected' && $this->reservation->decided_by === null) {
            $deadline = $this->reservation->approvalDeadlineForRequester()?->format('d M Y, g:ia');

            return $message
                ->subject("Reservation request for \"{$title}\" expired at closing")
                ->line("Your reservation request for \"{$title}\" was automatically rejected because it was not approved before {$deadline}.")
                ->line('You can submit a new request or ask a librarian for help.')
                ->action('Browse the catalogue', route('catalog.index'));
        }

        return match ($this->reservation->status) {
            'ready' => $message
                ->subject("Ready to collect: \"{$title}\"")
                ->line("Your reservation for \"{$title}\" has been approved and a copy is being held for you.")
                ->line('**Please collect it before '
                    .$this->reservation->pickupDeadlineForRequester()?->format('d M Y, g:ia')
                    .'** - after that it goes to the next member in the queue.')
                ->action('My reservations', route('member.reservations.index')),

            'waiting' => $message
                ->subject("You are in the queue for \"{$title}\"")
                ->line("Your reservation for \"{$title}\" has been approved, but every copy is currently on loan.")
                ->line('You are in the waiting queue - we will email you the moment a copy is held for you.')
                ->action('My reservations', route('member.reservations.index')),

            'rejected' => $message
                ->subject("Your reservation for \"{$title}\" was not approved")
                ->line("A librarian could not approve your reservation request for \"{$title}\".")
                ->line('This usually means the queue for that title is full. You are welcome to request it again later, or ask a librarian at the desk.')
                ->action('Browse the catalogue', route('catalog.index')),

            default => $message
                ->subject("Update on your reservation for \"{$title}\"")
                ->line("The status of your reservation for \"{$title}\" is now: {$this->reservation->status}.")
                ->action('My reservations', route('member.reservations.index')),
        };
    }
}

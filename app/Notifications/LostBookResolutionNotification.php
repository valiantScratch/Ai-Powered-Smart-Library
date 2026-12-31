<?php

namespace App\Notifications;

use App\Models\LostBook;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the member what staff decided about a book they lost: either a
 * charge they now owe (market price + 20% processing charge, payable
 * online), or that a replacement copy closed the case.
 *
 * The charge case matters most - it is money the member owes without ever
 * having seen a screen about it.
 */
class LostBookResolutionNotification extends Notification
{
    public function __construct(private readonly LostBook $lostBook) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->lostBook->bookCopy->book->title;

        $message = (new MailMessage)->greeting("Hi {$notifiable->name},");

        if ($this->lostBook->status === 'awaiting_payment') {
            return $message
                ->subject("Charge for the lost book \"{$title}\"")
                ->line("A charge has been raised for the lost copy of \"{$title}\".")
                ->line('Market price: '.number_format((float) $this->lostBook->market_price_snapshot, 2).' Tk')
                ->line('Processing charge (20%): '.number_format((float) $this->lostBook->processing_charge, 2).' Tk')
                ->line('**Total payable: '.number_format((float) $this->lostBook->total_payable, 2).' Tk**')
                ->action('Pay online', route('member.lost-books.index'))
                ->line('The case stays open until the payment goes through.');
        }

        return $message
            ->subject("Lost book case closed - \"{$title}\"")
            ->line("Your replacement copy of \"{$title}\" has been received and the case is now closed.")
            ->line('Thank you for sorting it out.')
            ->action('My lost books', route('member.lost-books.index'));
    }
}

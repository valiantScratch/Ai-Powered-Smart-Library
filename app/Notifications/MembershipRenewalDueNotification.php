<?php

namespace App\Notifications;

use App\Models\Membership;
use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when Auto-Renewal is ON and a paid plan has reached its renewal date.
 */
class MembershipRenewalDueNotification extends Notification
{
    public function __construct(
        private readonly Membership $membership,
        private readonly Payment $payment,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $tier = $this->membership->tier;

        return (new MailMessage)
            ->subject('Action needed: your membership renewal payment')
            ->greeting("Hi {$notifiable->name},")
            ->line("You have Auto-Renewal switched ON, so we've prepared the renewal of your {$tier->name} plan for another 12 months.")
            ->line('Amount due: '.number_format((float) $this->payment->amount, 2).' '.$this->payment->currency.'.')
            ->action('Pay renewal online', route('member.membership.index'))
            ->line('Your paid plan has moved to Basic until this renewal payment is completed. Completing payment will reactivate your paid plan.')
            ->line('You can turn Auto-Renewal off at any time from your Membership page - nothing is ever charged without you completing a payment yourself.')
            ->line('Thank you for using the Smart Library!');
    }
}

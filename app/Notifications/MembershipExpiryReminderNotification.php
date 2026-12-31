<?php

namespace App\Notifications;

use App\Models\Membership;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MembershipExpiryReminderNotification extends Notification
{
    public function __construct(private readonly Membership $membership) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $tier = $this->membership->tier;
        $isPaid = ($tier->price ?? 0) > 0;

        $mail = (new MailMessage)
            ->subject('Your library membership renewal is due soon')
            ->greeting("Hi {$notifiable->name},")
            ->line("Your {$tier->name} membership renewal is due on {$this->membership->expires_at->format('d M Y')}.");

        if (! $isPaid) {
            $mail->line('Your free plan will renew automatically - no action needed.');

            return $mail->line('Thank you for using the Smart Library!');
        }

        $mail->line('Renewal amount: '.number_format((float) $tier->price, 2).' Tk.');

        if ($this->membership->auto_renew) {
            $mail->line("You have Auto-Renewal switched ON, so we'll email you a payment link on the renewal date. Your plan will move to Basic until you complete payment; nothing is charged automatically.");
        } else {
            $mail->line('Auto-Renewal is switched OFF, so nothing will be charged. Renew online from your Membership page before that date, or your plan will change to the free Basic plan.');
        }

        return $mail->action('Manage your membership', route('member.membership.index'))
            ->line('Thank you for using the Smart Library!');
    }
}

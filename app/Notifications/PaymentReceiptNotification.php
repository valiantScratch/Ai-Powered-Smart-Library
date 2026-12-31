<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The receipt for money that actually arrived. Sent from PaymentService the
 * moment the gateway's payment is verified and the order is fulfilled, so
 * it doubles as confirmation that the thing paid for is now in force: the
 * plan is active, the fine is cleared, the lost-book case is closed.
 */
class PaymentReceiptNotification extends Notification
{
    public function __construct(private readonly Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $amount = number_format((float) $this->payment->amount, 2).' '.$this->payment->currency;

        return (new MailMessage)
            ->subject('Payment received - '.$this->payment->description())
            ->greeting("Hi {$notifiable->name},")
            ->line("We have received your payment of **{$amount}**.")
            ->line('For: '.$this->payment->description())
            ->line('Reference: '.$this->payment->transaction_id)
            ->line('Paid on: '.$this->payment->paid_at?->format('d M Y, g:ia'))
            ->line($this->outcome())
            ->action('View this receipt', route('payments.show', $this->payment))
            ->line('Keep this email for your records.');
    }

    /** What the money actually bought - stated plainly, per purpose. */
    private function outcome(): string
    {
        return match ($this->payment->purpose) {
            Payment::PURPOSE_MEMBERSHIP => 'Your membership plan is now active.',
            Payment::PURPOSE_FINE => 'That fine is now settled and no longer outstanding.',
            Payment::PURPOSE_LOST_BOOK => 'The lost-book case is now closed.',
            default => 'Your account has been updated.',
        };
    }
}

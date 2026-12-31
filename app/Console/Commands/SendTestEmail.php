<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Proves - or disproves - that this installation can actually deliver an
 * email, which is not the same question as "does the notification code
 * work". The whole app can be sending notifications perfectly while
 * MAIL_MAILER=log quietly writes them all to storage/logs/laravel.log and
 * nothing ever leaves the machine.
 *
 *     php artisan mail:test you@example.com
 *
 * Reports the driver in use, and on failure the raw SMTP error rather than
 * a swallowed exception - the error text ("authentication failed",
 * "connection refused") is what tells you which setting is wrong.
 */
class SendTestEmail extends Command
{
    protected $signature = 'mail:test {email : Where to send the test message}';

    protected $description = 'Send a test email through the configured mailer and report exactly what happened.';

    public function handle(): int
    {
        $to = (string) $this->argument('email');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error("\"{$to}\" is not a valid email address.");

            return self::FAILURE;
        }

        $mailer = config('mail.default');

        $this->line('Mailer:  '.$mailer);

        if ($mailer === 'smtp') {
            $this->line('Host:    '.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port'));
            $this->line('Auth as: '.(config('mail.mailers.smtp.username') ?: '(none)'));
        }

        $this->line('From:    '.config('mail.from.address'));
        $this->line('To:      '.$to);
        $this->newLine();

        try {
            Mail::raw(
                "This is a test message from the Smart University Library system.\n\n"
                ."If you are reading it in your inbox, outgoing email is configured correctly.\n"
                .'Sent at '.now()->toDayDateTimeString().'.',
                fn ($message) => $message->to($to)->subject('Library system - test email')
            );
        } catch (Throwable $e) {
            $this->error('Sending FAILED: '.$e->getMessage());
            $this->newLine();
            $this->line('Check MAIL_HOST / MAIL_PORT / MAIL_USERNAME / MAIL_PASSWORD in .env, then run');
            $this->line('  php artisan config:clear');
            $this->line('and try again.');

            return self::FAILURE;
        }

        if ($mailer === 'log') {
            $this->warn('Handed to the "log" mailer - NOTHING was actually sent.');
            $this->line('The message was written to storage/logs/laravel.log instead.');
            $this->line('Configure SMTP under Admin -> Email Settings (or MAIL_MAILER=smtp in .env) to send for real.');

            return self::SUCCESS;
        }

        $this->info('Accepted by the mail server with no errors.');
        $this->line('Check the inbox (and the spam folder) for "Library system - test email".');

        return self::SUCCESS;
    }
}

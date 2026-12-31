<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Services\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Admin "Email Settings": the SMTP account the library sends from, entered
 * here instead of in .env, plus a "Send test email" button that performs a
 * REAL send and reports the raw SMTP error when it fails.
 *
 * That test button is the whole point of the screen. Mail failures are
 * silent by nature - the app carries on, the notification is logged as
 * sent, and nobody finds out until a member says they never got their
 * overdue notice.
 */
class MailSettingController extends Controller
{
    public function __construct(private readonly MailSettings $settings) {}

    public function edit(): View
    {
        return view('admin.mail-settings.edit', [
            'values' => $this->settings->formValues(),
            'schemes' => MailSettings::SCHEMES,
            'passwordHint' => $this->settings->passwordHint(),
            'isLogOnly' => $this->settings->isLogOnly(),
            // The answer to "the member says they never got it": what we
            // sent, to whom, when, and whether it errored.
            'recentEmails' => NotificationLog::with('user')->latest('sent_at')->take(12)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->settings->save($this->validated($request));

        // Take effect for the rest of THIS request too, so the page the
        // admin lands on reflects what they just saved.
        $this->settings->apply();

        return redirect()->route('admin.mail-settings.edit')->with('success', 'Email settings saved.');
    }

    /**
     * Saves nothing: applies the values in the form to this request only,
     * sends one real message, and reports exactly what the mail server
     * said. So a wrong password is discovered here rather than by a member
     * not receiving their due-date reminder.
     */
    public function test(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $to = $request->validate([
            'test_email' => ['required', 'email'],
        ])['test_email'];

        // A blank password field means "use the saved one" here too.
        if (($validated['mail_password'] ?? '') === '') {
            $validated['mail_password'] = $this->settings->password();
        }

        $this->applyForTest($validated);

        if (config('mail.default') === 'log') {
            return back()->withInput()->with('error',
                'The mailer is set to "Log only", so nothing was sent - the message went to storage/logs/laravel.log. '
                .'Choose SMTP and enter your credentials to send for real.');
        }

        try {
            Mail::raw(
                "This is a test message from the Smart University Library system.\n\n"
                ."If you are reading it in your inbox, outgoing email is configured correctly.\n"
                .'Sent at '.now()->toDayDateTimeString().'.',
                fn ($message) => $message->to($to)->subject('Library system - test email')
            );
        } catch (Throwable $e) {
            return back()->withInput()->with('error', 'Sending failed: '.$e->getMessage());
        }

        return back()->withInput()->with('success',
            "Test email accepted by {$validated['mail_host']} and sent to {$to}. Check the inbox (and the spam folder).");
    }

    /** @param array<string, string|null> $values */
    private function applyForTest(array $values): void
    {
        config([
            'mail.default' => $values['mail_mailer'],
            'mail.mailers.smtp.host' => $values['mail_host'],
            'mail.mailers.smtp.port' => (int) $values['mail_port'],
            'mail.mailers.smtp.scheme' => $values['mail_scheme'] ?: null,
            'mail.mailers.smtp.username' => $values['mail_username'] ?: null,
            'mail.mailers.smtp.password' => $values['mail_password'] ?: null,
            'mail.from.address' => $values['mail_from_address'],
            'mail.from.name' => $values['mail_from_name'],
        ]);

        // The mail manager caches a built mailer per name, so without this
        // the test would keep using the transport built from the OLD
        // settings and cheerfully report success on a wrong password.
        Mail::purge($values['mail_mailer']);
    }

    /** @return array<string, string|null> */
    private function validated(Request $request): array
    {
        $rules = [
            'mail_mailer' => ['required', 'in:smtp,log'],
            'mail_from_address' => ['required', 'email'],
            'mail_from_name' => ['required', 'string', 'max:100'],
            'mail_scheme' => ['nullable', 'in:'.implode(',', array_keys(MailSettings::SCHEMES))],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
        ];

        // Host and port only matter for SMTP; requiring them would block an
        // admin who is deliberately switching back to log-only.
        $rules['mail_host'] = $request->input('mail_mailer') === 'smtp'
            ? ['required', 'string', 'max:255']
            : ['nullable', 'string', 'max:255'];

        $rules['mail_port'] = $request->input('mail_mailer') === 'smtp'
            ? ['required', 'integer', 'min:1', 'max:65535']
            : ['nullable', 'integer', 'min:1', 'max:65535'];

        $validated = $request->validate($rules);

        return array_merge(array_fill_keys(MailSettings::KEYS, null), $validated);
    }
}

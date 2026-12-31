<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * SMTP credentials entered in the admin panel (Admin -> Email Settings)
 * rather than in .env, and pushed into Laravel's mail config at boot.
 *
 * Why not just .env: the person running this library is not going to edit
 * a dotfile and remember `php artisan config:clear`. The rest of the
 * system's configuration (AI, membership tiers) is already administered
 * from the UI, and mail is the one remaining thing that silently does
 * nothing when it is wrong.
 *
 * .env stays the fallback: with nothing saved here, mail behaves exactly as
 * the file says (MAIL_MAILER=log by default, which sends NOTHING and only
 * writes to storage/logs/laravel.log).
 *
 * The password is stored encrypted and is never sent back to the browser -
 * only a masked hint, the same way the OpenRouter key is handled.
 */
class MailSettings
{
    /** Settings-table keys, in the order the form shows them. */
    public const KEYS = [
        'mail_mailer',
        'mail_host',
        'mail_port',
        'mail_scheme',
        'mail_username',
        'mail_password',
        'mail_from_address',
        'mail_from_name',
    ];

    /**
     * How the encryption dropdown maps onto Laravel's "scheme": null lets
     * Symfony decide from the port (465 = implicit TLS, anything else =
     * STARTTLS when the server offers it), which is right far more often
     * than a hand-picked value.
     */
    public const SCHEMES = [
        '' => 'Automatic (recommended) - decided from the port',
        'smtp' => 'STARTTLS - usually port 587',
        'smtps' => 'SSL/TLS - usually port 465',
    ];

    /**
     * Applies whatever the admin saved on top of the config loaded from
     * .env. Called from AppServiceProvider::boot(), so it must never throw:
     * on a fresh clone the settings table does not exist yet, and a mail
     * misconfiguration must not take the whole site down.
     */
    public function apply(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $values = $this->stored();
        } catch (Throwable) {
            return;
        }

        if (($values['mail_mailer'] ?? null) === null) {
            return; // Nothing configured here - .env stays in charge.
        }

        config([
            'mail.default' => $values['mail_mailer'],
            'mail.mailers.smtp.host' => $values['mail_host'] ?: config('mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => (int) ($values['mail_port'] ?: config('mail.mailers.smtp.port')),
            // Empty string means "let Symfony choose" - it must reach the
            // config as null, not as "", or the transport rejects it.
            'mail.mailers.smtp.scheme' => $values['mail_scheme'] ?: null,
            'mail.mailers.smtp.username' => $values['mail_username'] ?: null,
            'mail.mailers.smtp.password' => $values['mail_password'] ?: null,
            'mail.from.address' => $values['mail_from_address'] ?: config('mail.from.address'),
            'mail.from.name' => $values['mail_from_name'] ?: config('mail.from.name'),
        ]);
    }

    /** @var array<string, string|null>|null memoised: apply() runs on every request */
    private ?array $cache = null;

    /**
     * Every stored value, with the password decrypted. Keys that were never
     * saved come back null.
     *
     * Read in ONE query, not one per key: this is on the boot path of every
     * single request.
     *
     * @return array<string, string|null>
     */
    public function stored(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $rows = Setting::whereIn('key', self::KEYS)->pluck('value', 'key');

        $values = [];

        foreach (self::KEYS as $key) {
            $values[$key] = $rows[$key] ?? null;
        }

        $values['mail_password'] = $this->decrypt($values['mail_password']);

        return $this->cache = $values;
    }

    /** The current values for the form, falling back to what .env provides. */
    public function formValues(): array
    {
        $stored = $this->stored();

        return [
            'mail_mailer' => $stored['mail_mailer'] ?? config('mail.default'),
            'mail_host' => $stored['mail_host'] ?? config('mail.mailers.smtp.host'),
            'mail_port' => (string) ($stored['mail_port'] ?? config('mail.mailers.smtp.port')),
            'mail_scheme' => $stored['mail_scheme'] ?? (string) config('mail.mailers.smtp.scheme'),
            'mail_username' => $stored['mail_username'] ?? config('mail.mailers.smtp.username'),
            'mail_from_address' => $stored['mail_from_address'] ?? config('mail.from.address'),
            'mail_from_name' => $stored['mail_from_name'] ?? config('mail.from.name'),
        ];
    }

    /** The decrypted SMTP password; null when unset or undecryptable (APP_KEY changed). */
    public function password(): ?string
    {
        return $this->stored()['mail_password'];
    }

    private function decrypt(?string $encrypted): ?string
    {
        if (! $encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    /** Masked hint for the form - the real password never goes back to the browser. */
    public function passwordHint(): ?string
    {
        $password = $this->password();

        return $password ? str_repeat('•', 8).substr($password, -2) : null;
    }

    /**
     * Saves the form. A blank password means "keep the one already saved",
     * so the admin can change the host without re-typing their credentials.
     *
     * @param  array<string, string|null>  $values
     */
    public function save(array $values): void
    {
        foreach (self::KEYS as $key) {
            if ($key === 'mail_password') {
                continue;
            }

            Setting::set($key, (string) ($values[$key] ?? ''));
        }

        if (($values['mail_password'] ?? '') !== '' && $values['mail_password'] !== null) {
            Setting::set('mail_password', Crypt::encryptString($values['mail_password']));
        }

        // What we just wrote is now the truth; drop the copy read earlier
        // in this request so apply() below sees the new values.
        $this->cache = null;
    }

    /** True when mail is going nowhere - the default, and the thing admins miss. */
    public function isLogOnly(): bool
    {
        return config('mail.default') === 'log';
    }
}

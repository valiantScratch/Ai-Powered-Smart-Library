<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * SMTP credentials administered from the panel instead of .env.
 *
 * The point of the screen is that mail failures stop being silent: the
 * settings apply immediately, and the test button performs a real send and
 * reports what the server said.
 */
class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'mail_mailer' => 'smtp',
            'mail_host' => 'sandbox.smtp.mailtrap.io',
            'mail_port' => '2525',
            'mail_scheme' => '',
            'mail_username' => 'library-user',
            'mail_password' => 'secret-smtp-password',
            'mail_from_address' => 'library@example.test',
            'mail_from_name' => 'Smart University Library',
        ], $overrides);
    }

    public function test_an_admin_can_save_smtp_settings_and_they_take_effect(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/mail-settings', $this->validSettings())
            ->assertRedirect(route('admin.mail-settings.edit'))
            ->assertSessionHas('success');

        // Stored...
        $this->assertSame('smtp', Setting::get('mail_mailer'));
        $this->assertSame('sandbox.smtp.mailtrap.io', Setting::get('mail_host'));

        // ...and pushed into the live mail config, without touching .env.
        app(MailSettings::class)->apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('sandbox.smtp.mailtrap.io', config('mail.mailers.smtp.host'));
        $this->assertSame(2525, config('mail.mailers.smtp.port'));
        $this->assertSame('library@example.test', config('mail.from.address'));
        // An empty encryption choice must reach the transport as null.
        $this->assertNull(config('mail.mailers.smtp.scheme'));
    }

    public function test_the_smtp_password_is_stored_encrypted_and_never_shown_back(): void
    {
        $this->actingAs($this->admin())->post('/admin/mail-settings', $this->validSettings());

        $stored = Setting::get('mail_password');

        $this->assertNotSame('secret-smtp-password', $stored);
        $this->assertSame('secret-smtp-password', Crypt::decryptString($stored));

        $this->actingAs($this->admin())->get('/admin/mail-settings')
            ->assertOk()
            ->assertDontSee('secret-smtp-password');
    }

    /** Changing the host must not force the admin to re-type their password. */
    public function test_leaving_the_password_blank_keeps_the_saved_one(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/mail-settings', $this->validSettings());
        $this->actingAs($admin)->post('/admin/mail-settings', $this->validSettings([
            'mail_host' => 'smtp.gmail.com',
            'mail_password' => '',
        ]));

        $this->assertSame('smtp.gmail.com', Setting::get('mail_host'));
        $this->assertSame('secret-smtp-password', app(MailSettings::class)->password());
    }

    public function test_the_test_button_sends_a_real_message_and_reports_success(): void
    {
        // Mail::fake() records mailables, not raw sends, so assert on the
        // facade itself: exactly one real send is attempted, through a
        // transport rebuilt from the values in the form.
        Mail::shouldReceive('purge')->once()->with('smtp');
        Mail::shouldReceive('raw')->once();

        $this->actingAs($this->admin())
            ->post('/admin/mail-settings/test', $this->validSettings(['test_email' => 'someone@example.test']))
            ->assertSessionHas('success');

        // Nothing is saved by a test - it only tries the values in the form.
        $this->assertNull(Setting::get('mail_host'));
    }

    /** An SMTP error must reach the admin verbatim - that text is the diagnosis. */
    public function test_a_failing_send_reports_the_servers_own_error(): void
    {
        Mail::shouldReceive('purge')->once();
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Expected response code "250" but got "535 Authentication failed"'));

        $response = $this->actingAs($this->admin())
            ->post('/admin/mail-settings/test', $this->validSettings(['test_email' => 'someone@example.test']));

        $response->assertSessionHas('error');
        $this->assertStringContainsString('535 Authentication failed', session('error'));
    }

    /** "Log only" is the trap this screen exists to expose, so say so plainly. */
    public function test_testing_while_on_log_only_reports_that_nothing_was_sent(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/mail-settings/test', $this->validSettings([
            'mail_mailer' => 'log',
            'test_email' => 'someone@example.test',
        ]));

        $response->assertSessionHas('error');
        $this->assertStringContainsString('nothing was sent', session('error'));
    }

    public function test_smtp_requires_a_host_and_port(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/mail-settings', $this->validSettings(['mail_host' => '', 'mail_port' => '']))
            ->assertSessionHasErrors(['mail_host', 'mail_port']);
    }

    public function test_a_member_cannot_reach_the_email_settings(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/mail-settings')
            ->assertForbidden();
    }

    /** With nothing saved, .env stays in charge - the app must boot unchanged. */
    public function test_unconfigured_settings_leave_the_env_configuration_alone(): void
    {
        config(['mail.default' => 'log', 'mail.mailers.smtp.host' => '127.0.0.1']);

        app(MailSettings::class)->apply();

        $this->assertSame('log', config('mail.default'));
        $this->assertSame('127.0.0.1', config('mail.mailers.smtp.host'));
    }
}

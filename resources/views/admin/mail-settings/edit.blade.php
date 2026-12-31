@extends('layouts.app')

@section('title', 'Email Settings')

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Outgoing Email (SMTP)</div>
                <div class="card-body">
                    @if ($isLogOnly)
                        <div class="alert alert-warning d-flex gap-2">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div>
                                <strong>No email is being delivered.</strong>
                                The mailer is set to <em>Log only</em>, so due-date reminders, overdue notices, fine
                                alerts, reservation-ready emails and membership invoices are written to
                                <code>storage/logs/laravel.log</code> and never reach anyone.
                            </div>
                        </div>
                    @endif

                    <p class="text-muted small">
                        Enter the SMTP account the library should send from. These values override anything in
                        <code>.env</code> and take effect immediately - no config cache to clear. The password is
                        stored encrypted and is never shown back to you.
                    </p>

                    {{-- One form, two submit buttons: "Save" persists the settings, "Send Test
                         Email" (formaction) performs a real send with the values in the form
                         WITHOUT saving them. --}}
                    <form method="POST" action="{{ route('admin.mail-settings.update') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="mail_mailer" class="form-label">Sending method</label>
                            <select name="mail_mailer" id="mail_mailer" class="form-select @error('mail_mailer') is-invalid @enderror">
                                <option value="smtp" @selected(old('mail_mailer', $values['mail_mailer']) === 'smtp')>
                                    SMTP - really send email
                                </option>
                                <option value="log" @selected(old('mail_mailer', $values['mail_mailer']) === 'log')>
                                    Log only - write to storage/logs/laravel.log, send nothing
                                </option>
                            </select>
                            @error('mail_mailer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-8">
                                <label for="mail_host" class="form-label">SMTP host</label>
                                <input type="text" class="form-control @error('mail_host') is-invalid @enderror"
                                       id="mail_host" name="mail_host" placeholder="smtp.gmail.com"
                                       value="{{ old('mail_host', $values['mail_host']) }}">
                                @error('mail_host') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-4">
                                <label for="mail_port" class="form-label">Port</label>
                                <input type="number" class="form-control @error('mail_port') is-invalid @enderror"
                                       id="mail_port" name="mail_port" placeholder="587"
                                       value="{{ old('mail_port', $values['mail_port']) }}">
                                @error('mail_port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mb-3 mt-3">
                            <label for="mail_scheme" class="form-label">Encryption</label>
                            <select name="mail_scheme" id="mail_scheme" class="form-select @error('mail_scheme') is-invalid @enderror">
                                @foreach ($schemes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('mail_scheme', $values['mail_scheme']) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('mail_scheme') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="mail_username" class="form-label">Username</label>
                                <input type="text" class="form-control @error('mail_username') is-invalid @enderror"
                                       id="mail_username" name="mail_username" autocomplete="off"
                                       value="{{ old('mail_username', $values['mail_username']) }}">
                                @error('mail_username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="mail_password" class="form-label">Password</label>
                                <input type="password" class="form-control @error('mail_password') is-invalid @enderror"
                                       id="mail_password" name="mail_password" autocomplete="new-password"
                                       placeholder="{{ $passwordHint ? 'Saved: '.$passwordHint.' - leave blank to keep it' : '' }}">
                                @error('mail_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">
                                    Gmail needs an <strong>App Password</strong>, not your normal password.
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mt-0">
                            <div class="col-sm-6">
                                <label for="mail_from_address" class="form-label">From address</label>
                                <input type="email" class="form-control @error('mail_from_address') is-invalid @enderror"
                                       id="mail_from_address" name="mail_from_address"
                                       value="{{ old('mail_from_address', $values['mail_from_address']) }}">
                                @error('mail_from_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="mail_from_name" class="form-label">From name</label>
                                <input type="text" class="form-control @error('mail_from_name') is-invalid @enderror"
                                       id="mail_from_name" name="mail_from_name"
                                       value="{{ old('mail_from_name', $values['mail_from_name']) }}">
                                @error('mail_from_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="mb-3">
                            <label for="test_email" class="form-label">Send a test email to</label>
                            <input type="email" class="form-control @error('test_email') is-invalid @enderror"
                                   id="test_email" name="test_email" placeholder="you@example.com"
                                   value="{{ old('test_email', auth()->user()->email) }}">
                            @error('test_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">
                                Sends one real message using the values above, without saving them.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Save Settings</button>
                        <button type="submit" class="btn btn-outline-secondary"
                                formaction="{{ route('admin.mail-settings.test') }}">
                            <i class="bi bi-send"></i> Send Test Email
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header">Free setups that work</div>
                <div class="card-body small">
                    <p class="mb-2"><strong>Mailtrap sandbox</strong> - captures mail in a web inbox instead of
                        emailing real members. Best while testing.</p>
                    <ul class="mb-3">
                        <li>Host <code>sandbox.smtp.mailtrap.io</code>, port <code>2525</code></li>
                        <li>Username and password from your Mailtrap inbox</li>
                    </ul>

                    <p class="mb-2"><strong>Gmail</strong> - delivers to real inboxes. Requires 2-Step Verification
                        and an App Password from
                        <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">Google</a>.</p>
                    <ul class="mb-3">
                        <li>Host <code>smtp.gmail.com</code>, port <code>587</code></li>
                        <li>Username is the full Gmail address; From address must match it</li>
                    </ul>

                    <p class="mb-2"><strong>Mailpit</strong> - a local catcher, no account, nothing leaves this PC.</p>
                    <ul class="mb-0">
                        <li>Run <code>mailpit.exe</code>, then host <code>127.0.0.1</code>, port <code>1025</code></li>
                        <li>Read the mail at <code>localhost:8025</code></li>
                    </ul>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">What the library emails</div>
                <div class="card-body small">
                    <p class="mb-1"><strong>Immediately, as it happens</strong> - no scheduler needed:</p>
                    <ul class="mb-3">
                        <li>Welcome email on registration</li>
                        <li>A book is issued (with its due date) or returned (with any fine)</li>
                        <li>A reservation is approved, queued or rejected</li>
                        <li>A payment succeeds (receipt)</li>
                        <li>A lost book is charged for or closed</li>
                    </ul>

                    <p class="mb-1"><strong>On a schedule</strong> - these need
                        <code>php artisan schedule:work</code> to be running:</p>
                    <ul class="mb-0">
                        <li>Due-date reminders (2 days before) and overdue alerts</li>
                        <li>Unpaid fine notices</li>
                        <li>A held copy going stale, and reservations that became ready</li>
                        <li>Membership expiry and the auto-renewal invoice</li>
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Recently sent</span>
                    <small class="text-muted">last {{ $recentEmails->count() }}</small>
                </div>
                @if ($recentEmails->isEmpty())
                    <div class="card-body small text-muted mb-0">
                        Nothing has been emailed yet. Register a member, issue a book, or use the test button
                        above - each one appears here with the time it went out.
                    </div>
                @else
                    <div class="list-group list-group-flush small">
                        @foreach ($recentEmails as $log)
                            <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div>
                                        <span class="badge bg-light text-dark border">{{ str_replace('_', ' ', $log->type) }}</span>
                                        @if (data_get($log->payload, 'failed'))
                                            <span class="badge bg-danger">failed</span>
                                        @endif
                                    </div>
                                    <div class="text-muted">{{ $log->user?->email ?? 'deleted user' }}</div>
                                    @if ($error = data_get($log->payload, 'error'))
                                        <div class="text-danger">{{ \Illuminate\Support\Str::limit($error, 120) }}</div>
                                    @endif
                                </div>
                                <span class="text-muted text-nowrap">{{ $log->sent_at?->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="card-footer small text-muted">
                    Also testable from the terminal: <code>php artisan mail:test you@example.com</code>
                </div>
            </div>
        </div>
    </div>
@endsection

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Laravel 12 registers the scheduler here instead of app/Console/Kernel.php.
// Run `php artisan schedule:work` locally to have these fire automatically.
Schedule::command('fines:recalculate')->daily();

// Paid plans move to free Basic on their renewal date. If Auto-Renewal is
// ON, a renewal invoice is raised and emailed, but the paid tier stays
// inactive until the member completes payment. Free plans are perpetual.
// Runs before the expiry-reminder emails below.
Schedule::command('memberships:process-renewals')->daily();

// Check frequently so held copies can pass to the next requester shortly
// after their requester's local 8 PM pickup cutoff.
Schedule::command('reservations:expire-stale')->everyFifteenMinutes();

// Pending reservation requests expire at 8 PM in the requester's browser
// time zone. The service compares each stored deadline to the current time.
Schedule::command('reservations:reject-unapproved')
    ->everyMinute();

// Smart Notification System: separate commands (one per notification type)
// rather than one combined command, so each is easy to point at
// individually when explaining the module.
//
// These are the SCHEDULED emails - deadlines that arrive with the passage
// of time. Emails that react to something happening (a book issued or
// returned, a reservation decided, a payment clearing, a lost book
// charged, a new registration) are sent immediately by the services
// themselves through App\Services\Notifier, and do NOT wait for the
// scheduler. Everything here is a daily digest by nature.
Schedule::command('notifications:due-date-reminders')->daily();
Schedule::command('notifications:overdue-alerts')->daily();
Schedule::command('notifications:fine-notices')->daily();
Schedule::command('notifications:membership-expiry-reminders')->daily();

// The exception: a held copy is only kept until the next local 8 PM cutoff,
// so a daily sweep could eat most of the member's pickup time. Reservations decided by a
// librarian are emailed instantly; this catches the other route to 'ready'
// - a copy freed by a return or an expired hold passing down the queue.
Schedule::command('notifications:reservation-ready-alerts')->everyFifteenMinutes();

<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Models\NotificationLog;
use App\Notifications\DueDateReminderNotification;
use Illuminate\Console\Command;

/** Emails members whose active loan is due in exactly 2 days. */
class SendDueDateReminders extends Command
{
    protected $signature = 'notifications:due-date-reminders';

    protected $description = 'Email members whose loans are due in 2 days.';

    private const REMIND_DAYS_BEFORE = 2;

    public function handle(): int
    {
        $loans = Loan::where('status', 'active')
            ->whereDate('due_at', now()->addDays(self::REMIND_DAYS_BEFORE)->toDateString())
            ->with('user')
            ->get();

        $sent = 0;

        foreach ($loans as $loan) {
            // Guard against sending the same reminder twice if the command runs more than once a day.
            $alreadySent = NotificationLog::where('user_id', $loan->user_id)
                ->where('type', 'due_reminder')
                ->where('related_type', $loan->getMorphClass())
                ->where('related_id', $loan->id)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $loan->user->notify(new DueDateReminderNotification($loan));

            NotificationLog::create([
                'user_id' => $loan->user_id,
                'type' => 'due_reminder',
                'related_type' => $loan->getMorphClass(),
                'related_id' => $loan->id,
                'sent_at' => now(),
                'payload' => ['due_at' => $loan->due_at->toDateString()],
            ]);

            $sent++;
        }

        $this->info("Sent {$sent} due-date reminder(s).");

        return self::SUCCESS;
    }
}

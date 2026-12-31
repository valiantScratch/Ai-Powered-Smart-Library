<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Models\NotificationLog;
use App\Notifications\OverdueAlertNotification;
use Illuminate\Console\Command;

/** Emails members with a currently overdue loan (once per loan, not repeated every day it stays overdue). */
class SendOverdueAlerts extends Command
{
    protected $signature = 'notifications:overdue-alerts';

    protected $description = 'Email members whose active loan is past its due date.';

    public function handle(): int
    {
        $overdueLoans = Loan::where('status', 'active')
            ->whereDate('due_at', '<', now())
            ->with('user')
            ->get();

        $sent = 0;

        foreach ($overdueLoans as $loan) {
            $alreadySent = NotificationLog::where('user_id', $loan->user_id)
                ->where('type', 'overdue_alert')
                ->where('related_type', $loan->getMorphClass())
                ->where('related_id', $loan->id)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $loan->user->notify(new OverdueAlertNotification($loan));

            NotificationLog::create([
                'user_id' => $loan->user_id,
                'type' => 'overdue_alert',
                'related_type' => $loan->getMorphClass(),
                'related_id' => $loan->id,
                'sent_at' => now(),
                'payload' => ['due_at' => $loan->due_at->toDateString()],
            ]);

            $sent++;
        }

        $this->info("Sent {$sent} overdue alert(s).");

        return self::SUCCESS;
    }
}

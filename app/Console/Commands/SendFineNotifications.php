<?php

namespace App\Console\Commands;

use App\Models\Fine;
use App\Models\NotificationLog;
use App\Notifications\FineNotification;
use Illuminate\Console\Command;

/** Emails members about any unpaid fine that hasn't been notified about yet. */
class SendFineNotifications extends Command
{
    protected $signature = 'notifications:fine-notices';

    protected $description = 'Email members about unpaid fines charged to their account.';

    public function handle(): int
    {
        $fines = Fine::where('status', 'unpaid')->with('user')->get();

        $sent = 0;

        foreach ($fines as $fine) {
            $alreadySent = NotificationLog::where('user_id', $fine->user_id)
                ->where('type', 'fine_notice')
                ->where('related_type', $fine->getMorphClass())
                ->where('related_id', $fine->id)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $fine->user->notify(new FineNotification($fine));

            NotificationLog::create([
                'user_id' => $fine->user_id,
                'type' => 'fine_notice',
                'related_type' => $fine->getMorphClass(),
                'related_id' => $fine->id,
                'sent_at' => now(),
                'payload' => ['amount' => $fine->amount, 'days_late' => $fine->days_late],
            ]);

            $sent++;
        }

        $this->info("Sent {$sent} fine notice(s).");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Membership;
use App\Models\NotificationLog;
use App\Notifications\MembershipExpiryReminderNotification;
use Illuminate\Console\Command;

/** Emails members whose active membership expires within the next 7 days. */
class SendMembershipExpiryReminders extends Command
{
    protected $signature = 'notifications:membership-expiry-reminders';

    protected $description = 'Email members whose active membership is about to expire.';

    private const REMIND_DAYS_BEFORE = 7;

    public function handle(): int
    {
        $memberships = Membership::where('status', 'active')
            ->whereBetween('expires_at', [now()->toDateString(), now()->addDays(self::REMIND_DAYS_BEFORE)->toDateString()])
            ->with('user', 'tier')
            ->get();

        $sent = 0;

        foreach ($memberships as $membership) {
            $alreadySent = NotificationLog::where('user_id', $membership->user_id)
                ->where('type', 'membership_expiry')
                ->where('related_type', $membership->getMorphClass())
                ->where('related_id', $membership->id)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $membership->user->notify(new MembershipExpiryReminderNotification($membership));

            NotificationLog::create([
                'user_id' => $membership->user_id,
                'type' => 'membership_expiry',
                'related_type' => $membership->getMorphClass(),
                'related_id' => $membership->id,
                'sent_at' => now(),
                'payload' => ['expires_at' => $membership->expires_at->toDateString()],
            ]);

            $sent++;
        }

        $this->info("Sent {$sent} membership expiry reminder(s).");

        return self::SUCCESS;
    }
}

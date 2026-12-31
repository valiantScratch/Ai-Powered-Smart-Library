<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use App\Models\Reservation;
use App\Notifications\ReservationAvailableNotification;
use Illuminate\Console\Command;

/** Emails members whose reservation just became 'ready' (a copy is being held for them). */
class SendReservationReadyAlerts extends Command
{
    protected $signature = 'notifications:reservation-ready-alerts';

    protected $description = 'Email members whose held reservation copy is ready for pickup.';

    public function handle(): int
    {
        $ready = Reservation::where('status', 'ready')->with('user')->get();

        $sent = 0;

        foreach ($ready as $reservation) {
            $alreadySent = NotificationLog::where('user_id', $reservation->user_id)
                ->where('type', 'reservation_ready')
                ->where('related_type', $reservation->getMorphClass())
                ->where('related_id', $reservation->id)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $reservation->user->notify(new ReservationAvailableNotification($reservation));

            NotificationLog::create([
                'user_id' => $reservation->user_id,
                'type' => 'reservation_ready',
                'related_type' => $reservation->getMorphClass(),
                'related_id' => $reservation->id,
                'sent_at' => now(),
                'payload' => ['pickup_deadline' => $reservation->pickup_deadline->toDateTimeString()],
            ]);

            $sent++;
        }

        $this->info("Sent {$sent} reservation-ready alert(s).");

        return self::SUCCESS;
    }
}

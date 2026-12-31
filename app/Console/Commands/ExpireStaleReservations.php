<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

/**
 * Runs every 15 minutes (see routes/console.php) to enforce the requester's
 * local 8 PM pickup cutoff: anyone who hasn't collected their held copy
 * in time gets skipped, penalized slightly, and the copy is offered to
 * the next person in that title's queue.
 */
class ExpireStaleReservations extends Command
{
    protected $signature = 'reservations:expire-stale';

    protected $description = "Expire 'ready' reservations past their local 8 PM pickup deadline and auto-skip to the next person in the queue.";

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->expireStalePickups();

        $this->info("Expired {$count} stale reservation(s) and auto-skipped to the next person in each queue.");

        return self::SUCCESS;
    }
}

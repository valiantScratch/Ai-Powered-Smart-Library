<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class RejectUnapprovedReservations extends Command
{
    protected $signature = 'reservations:reject-unapproved';

    protected $description = 'Reject pending reservation requests after the requester-local 8 PM closing deadline.';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->rejectUnapprovedRequests();

        $this->info("Automatically rejected {$count} pending reservation request(s) past their local closing deadline.");

        return self::SUCCESS;
    }
}

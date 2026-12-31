<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Command;

/**
 * Runs daily (see routes/console.php) to move due paid plans to Basic.
 * Auto-Renewal may raise a payment invoice, but does not extend the paid tier.
 */
class ProcessMembershipRenewals extends Command
{
    protected $signature = 'memberships:process-renewals';

    protected $description = 'Move memberships due for renewal to Basic and issue opted-in renewal invoices.';

    public function handle(MembershipService $memberships): int
    {
        $count = $memberships->processOverdueRenewals();

        $this->info("Processed {$count} membership(s) due for renewal.");

        return self::SUCCESS;
    }
}

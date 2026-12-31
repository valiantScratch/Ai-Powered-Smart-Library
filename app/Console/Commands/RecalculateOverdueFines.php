<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Services\FineCalculator;
use Illuminate\Console\Command;

/**
 * Runs daily (see routes/console.php) to keep a running fine visible on
 * every loan that is currently overdue but not yet returned. The final,
 * authoritative fine is still calculated/saved by ReturnBookService at
 * the moment the book actually comes back - this command just lets
 * members and admins see "how much is accruing" before that happens.
 *
 * Deliberately leaves Loan::status as 'active' (overdue-ness is derived
 * from due_at instead, see Loan::isOverdue()) rather than flipping it to
 * the 'overdue' enum value - that would make the loan invisible to the
 * "user has N active loans" borrow-limit check and to the return flow,
 * which both filter on status = 'active'.
 */
class RecalculateOverdueFines extends Command
{
    protected $signature = 'fines:recalculate';

    protected $description = 'Recalculate running fines for all active loans that are past their due date.';

    public function handle(FineCalculator $calculator): int
    {
        $overdueLoans = Loan::where('status', 'active')
            ->whereDate('due_at', '<', now())
            ->get();

        foreach ($overdueLoans as $loan) {
            $daysLate = (int) $loan->due_at->diffInDays(now());

            $loan->fine()->updateOrCreate(
                ['loan_id' => $loan->id],
                [
                    'user_id' => $loan->user_id,
                    'days_late' => $daysLate,
                    'amount' => $calculator->calculate($daysLate),
                    'status' => 'unpaid',
                ]
            );
        }

        $this->info("Recalculated running fines for {$overdueLoans->count()} overdue loan(s).");

        return self::SUCCESS;
    }
}

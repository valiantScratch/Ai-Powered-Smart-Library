<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * Staff view and adjustment controls for finalized fines. Payments remain
 * online-only; admins may adjust or waive unpaid fines while preserving
 * their ledger and audit history.
 */
class FineController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'unpaid';

        $fines = Fine::with(['user', 'waivedBy', 'loan.bookCopy.book'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.fines.index', [
            'fines' => $fines,
            'status' => $status,
            'outstandingTotal' => Fine::where('status', 'unpaid')->sum('amount'),
            'collectedTotal' => Fine::where('status', 'paid')->sum('amount'),
        ]);
    }

    public function update(Request $request, Fine $fine): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'reason' => ['required', 'string', 'max:160'],
        ]);

        try {
            DB::transaction(function () use ($fine, $validated) {
                $lockedFine = Fine::whereKey($fine->id)->lockForUpdate()->firstOrFail();
                $this->assertManageable($lockedFine);

                if (round((float) $lockedFine->amount, 2) === round((float) $validated['amount'], 2)) {
                    throw new RuntimeException('Enter an amount different from the current fine.');
                }

                $oldAmount = (float) $lockedFine->amount;
                $lockedFine->update([
                    'amount' => $validated['amount'],
                    'notes' => $validated['reason'],
                ]);

                $this->auditLogger->log(
                    'fine.amount_adjusted',
                    $lockedFine,
                    sprintf(
                        'Fine amount for user #%d adjusted from %.2f Tk to %.2f Tk. Reason: %s',
                        $lockedFine->user_id,
                        $oldAmount,
                        (float) $lockedFine->amount,
                        $validated['reason'],
                    )
                );
            });
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Fine amount updated. The adjustment has been recorded in the audit log.');
    }

    public function waive(Request $request, Fine $fine): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:160'],
        ]);

        try {
            DB::transaction(function () use ($fine, $validated, $request) {
                $lockedFine = Fine::whereKey($fine->id)->lockForUpdate()->firstOrFail();
                $this->assertManageable($lockedFine);

                $lockedFine->update([
                    'status' => 'waived',
                    'waived_by' => $request->user()->id,
                    'notes' => $validated['reason'],
                ]);
            });
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Fine waived. It is no longer due, and the decision has been recorded in the audit log.');
    }

    private function assertManageable(Fine $fine): void
    {
        if ($fine->status !== 'unpaid') {
            throw new RuntimeException('Only unpaid fines can be changed.');
        }

        if ($fine->loan()->where('status', 'returned')->whereNotNull('returned_at')->doesntExist()) {
            throw new RuntimeException('A fine can only be changed after its book has been returned.');
        }

        if ($fine->payments()->where('status', 'pending')->exists()) {
            throw new RuntimeException('This fine has an online payment in progress. Wait for it to finish before making changes.');
        }
    }
}

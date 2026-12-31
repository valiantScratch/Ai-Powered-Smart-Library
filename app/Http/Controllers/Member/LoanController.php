<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoanController extends Controller
{
    /** A member's own borrowing history - both active and past loans. */
    public function index(Request $request): View
    {
        $loans = $request->user()->loans()
            ->with('bookCopy.book')
            ->latest('issued_at')
            ->paginate(15);
        $reviewedBookIds = $request->user()->reviews()->pluck('book_id')->all();

        return view('member.loans.index', [
            'loans' => $loans,
            'reviewedBookIds' => $reviewedBookIds,
        ]);
    }

    public function requestHandover(Request $request, Loan $loan): RedirectResponse
    {
        abort_if($loan->user_id !== $request->user()->id, 403, 'This is not your loan.');

        DB::transaction(function () use ($loan) {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->status !== 'active') {
                abort(409, 'Only an active loan can be handed over.');
            }

            if ($lockedLoan->handover_requested_at) {
                abort(409, 'A handover request has already been sent for this loan.');
            }

            $lockedLoan->update(['handover_requested_at' => now()]);
        });

        return back()->with('success', 'Handover request sent. A librarian will verify the returned book.');
    }
}

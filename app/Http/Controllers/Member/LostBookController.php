<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LostBook;
use App\Services\LostBookService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * A member's own lost-book cases. When staff decide a case is settled by
 * payment rather than replacement, the charge (market price + 20%
 * processing charge) is paid here, online - which is what closes the case.
 */
class LostBookController extends Controller
{
    public function __construct(
        private readonly LostBookService $lostBookService,
        private readonly PaymentService $payments,
    ) {}

    public function index(Request $request): View
    {
        return view('member.lost-books.index', [
            'cases' => $request->user()->lostBooks()
                ->with(['bookCopy.book', 'replacementCopy'])
                ->latest()
                ->paginate(15),
        ]);
    }

    /** A member reporting one of their OWN currently-borrowed books as lost. */
    public function store(Request $request, Loan $loan): RedirectResponse
    {
        abort_if($loan->user_id !== $request->user()->id, 403, 'This is not your loan.');

        try {
            $this->lostBookService->report($loan, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Thanks for letting us know - our staff will follow up on next steps.');
    }

    /** Settle the replacement charge online. */
    public function pay(Request $request, LostBook $lostBook): RedirectResponse
    {
        abort_if($lostBook->user_id !== $request->user()->id, 403, 'This is not your case.');

        try {
            $payment = $this->payments->forLostBook($lostBook);

            return redirect()->away($this->payments->checkoutUrl($payment));
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

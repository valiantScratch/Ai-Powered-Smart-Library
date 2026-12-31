<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use App\Services\IssueBookService;
use App\Services\ReturnBookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Staff-facing circulation desk: issuing a book to a member and recording
 * a return. The actual borrowing-rule / fine logic lives in
 * IssueBookService / ReturnBookService - this controller is just the
 * HTTP + form layer around them.
 */
class LoanController extends Controller
{
    public function __construct(
        private readonly IssueBookService $issueBookService,
        private readonly ReturnBookService $returnBookService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'active';

        $loans = Loan::with([
            'bookCopy.book',
            'user' => fn ($query) => $query->withCount([
                'lostBooks as pending_lost_books_count' => fn ($q) => $q->whereIn('status', ['reported', 'awaiting_payment']),
            ]),
        ])
            ->when($status === 'handover_pending', fn ($q) => $q->whereNotNull('handover_requested_at')->where('status', 'active'))
            ->when($status === 'overdue', fn ($q) => $q->where('status', 'active')->whereDate('due_at', '<', now()))
            ->when(! in_array($status, ['handover_pending', 'overdue', 'all'], true), fn ($q) => $q->where('status', $status))
            ->latest('issued_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.loans.index', [
            'loans' => $loans,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.loans.create', [
            // withCount for active loans avoids an N+1 query in the Blade
            // view (one query total instead of one per member listed).
            'members' => User::where('role', 'member')
                ->withCount([
                    'loans as active_loans_count' => fn ($q) => $q->where('status', 'active'),
                    'lostBooks as pending_lost_books_count' => fn ($q) => $q->whereIn('status', ['reported', 'awaiting_payment']),
                ])
                ->with('activeMembership.tier')
                ->orderBy('name')
                ->get(),
            // whereHas rather than HAVING on the subquery alias: MySQL
            // tolerates a HAVING without GROUP BY, but the SQLite the test
            // suite runs on rejects it outright.
            'books' => Book::withCount(['copies as available_copies_count' => fn ($q) => $q->where('status', 'available')])
                ->whereHas('copies', fn ($q) => $q->where('status', 'available'))
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'book_id' => ['required', 'exists:books,id'],
        ]);

        $member = User::findOrFail($validated['user_id']);
        $book = Book::findOrFail($validated['book_id']);
        $copy = $book->copies()->where('status', 'available')->first();

        if (! $copy) {
            return back()->withInput()->with('error', 'No available copies of that title right now.');
        }

        try {
            $this->issueBookService->issue($member, $copy, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.loans.index')->with('success', "\"{$book->title}\" issued to {$member->name}.");
    }

    public function returnBook(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'active') {
            return back()->with('error', 'This loan is not currently active.');
        }

        $handoverWasRequested = $loan->handover_requested_at !== null;
        $this->returnBookService->return($loan, $request->user());

        return back()->with('success', $handoverWasRequested
            ? 'Handover approved and book marked as returned.'
            : 'Book marked as returned.');
    }
}

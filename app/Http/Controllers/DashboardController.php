<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Landing page after login. Shows a different summary depending on role:
 * admins see library-wide operational stats, members see their own
 * account status. Each stat here is a thin query against a module's
 * table - as later phases add controllers/services for those modules,
 * this stays the single "at a glance" summary screen.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly RecommendationService $recommendations) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return view('dashboard.admin', $this->adminStats());
        }

        return view('dashboard.member', $this->memberStats($user));
    }

    private function adminStats(): array
    {
        return [
            'totalBooks' => Book::count(),
            'totalCopies' => BookCopy::count(),
            'availableCopies' => BookCopy::where('status', 'available')->count(),
            'totalMembers' => User::where('role', 'member')->count(),
            'activeLoans' => Loan::where('status', 'active')->count(),
            'overdueLoans' => Loan::where('status', 'active')
                ->whereDate('due_at', '<', now())
                ->count(),
            'unpaidFinesTotal' => Fine::where('status', 'unpaid')->sum('amount'),
            'pendingLostBooks' => LostBook::where('status', 'reported')->count(),
            'lostBooksAwaitingPayment' => LostBook::where('status', 'awaiting_payment')->count(),
            'waitingReservations' => Reservation::where('status', 'waiting')->count(),
            'pendingReservations' => Reservation::where('status', 'pending')->count(),
            // Money actually collected online this month - the headline
            // number now that every transaction goes through the gateway.
            'collectedThisMonth' => Payment::successful()
                ->where('paid_at', '>=', now()->startOfMonth())
                ->sum('amount'),
        ];
    }

    private function memberStats(User $user): array
    {
        return [
            'activeLoans' => $user->loans()->where('status', 'active')->with('bookCopy.book')->get(),
            'borrowLimit' => $user->currentBorrowLimit(),
            'hasActiveMembership' => $user->hasActiveMembership(),
            'membership' => $user->activeMembership,
            'unpaidFines' => $user->fines()->where('status', 'unpaid')->get(),
            // Lost-book charges the member still has to settle online.
            'lostBookCharges' => $user->lostBooks()->where('status', 'awaiting_payment')->with('bookCopy.book')->get(),
            'activeReservations' => $user->reservations()->whereIn('status', Reservation::ACTIVE_STATUSES)->with('book')->get(),
            'recommendations' => $this->recommendations->recommendationsFor($user, 6),
        ];
    }
}

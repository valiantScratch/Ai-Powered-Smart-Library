<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): View
    {
        // Ensure elapsed deadlines are reflected when the member opens history,
        // even when the host scheduler is not running.
        $this->reservations->rejectUnapprovedRequests();
        $this->reservations->expireStalePickups();

        // Live requests/queue spots first, then past reservations
        // (fulfilled/expired/cancelled/rejected) as history, so the member
        // can see what happened to every request they've made.
        $reservations = $request->user()->reservations()
            ->with('book')
            ->orderByRaw("CASE WHEN status IN ('pending', 'waiting', 'ready') THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15);

        return view('member.reservations.index', ['reservations' => $reservations]);
    }

    public function store(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'client_timezone' => ['nullable', 'string', 'timezone'],
        ]);

        try {
            $reservation = $this->reservations->reserve(
                $request->user(),
                $book,
                $validated['client_timezone'] ?? config('app.library_timezone', 'Asia/Dhaka'),
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $deadline = $reservation->approvalDeadlineForRequester()?->format('d M Y H:i');

        return back()->with(
            'success',
            "Your request for \"{$book->title}\" was sent to a librarian. It expires at {$deadline} if it isn't approved.",
        );
    }

    public function destroy(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_if($reservation->user_id !== $request->user()->id, 403, 'This is not your reservation.');

        if (! in_array($reservation->status, Reservation::ACTIVE_STATUSES, true)) {
            return back()->with('error', 'This reservation is no longer active.');
        }

        $this->reservations->cancel($reservation);

        return back()->with('success', 'Reservation cancelled.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Staff-facing view of every reservation queue, plus the action to hand
 * over a held copy once the member shows up at the desk.
 */
class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): View
    {
        // Catch up when the scheduler is not running on a local install.
        $this->reservations->rejectUnapprovedRequests();
        $this->reservations->expireStalePickups();

        // Default to the approval inbox - pending requests are the ones
        // that need librarian action.
        $status = $request->string('status')->toString() ?: 'pending';

        $reservationsQuery = Reservation::with([
            'book',
            'user' => fn ($query) => $query->withCount([
                'lostBooks as pending_lost_books_count' => fn ($q) => $q->whereIn('status', ['reported', 'awaiting_payment']),
            ]),
        ])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status));

        if ($status === 'pending') {
            $reservationsQuery->orderBy('created_at')->orderBy('id');
        } elseif ($status === 'waiting') {
            $reservationsQuery->orderBy('book_id')->orderBy('queue_position')->orderBy('created_at');
        } elseif ($status === 'ready') {
            $reservationsQuery->orderBy('pickup_deadline')->orderBy('created_at');
        } else {
            $reservationsQuery->latest()->orderBy('book_id')->orderBy('queue_position');
        }

        $reservations = $reservationsQuery->paginate(20)->withQueryString();

        return view('admin.reservations.index', [
            'reservations' => $reservations,
            'status' => $status,
            'pendingCount' => Reservation::pending()->count(),
        ]);
    }

    /** Approve a pending request: hold a copy if one is free, otherwise join the waiting queue. */
    public function approve(Request $request, Reservation $reservation): RedirectResponse
    {
        try {
            $approved = $this->reservations->approve($reservation, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($approved->status === 'rejected') {
            return back()->with('error', 'This request passed its local 8:00 PM approval deadline and has expired.');
        }

        $outcome = $approved->status === 'ready'
            ? 'a copy is now held for pickup until '
                .$approved->pickupDeadlineForRequester()?->format('d M Y H:i')
            : "they are #{$approved->queue_position} in the waiting queue";

        return back()->with('success', "Reservation approved for {$reservation->user->name} - {$outcome}.");
    }

    /** Reject a pending request. */
    public function reject(Request $request, Reservation $reservation): RedirectResponse
    {
        try {
            $this->reservations->reject($reservation, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Reservation request from {$reservation->user->name} rejected.");
    }

    public function fulfil(Request $request, Reservation $reservation): RedirectResponse
    {
        try {
            $this->reservations->fulfil($reservation, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Copy handed over to {$reservation->user->name}.");
    }

    /**
     * Staff cancels a reservation on a member's behalf (e.g. the member
     * phoned in, or an obviously stale request). Reuses the same service
     * cancel() as member self-cancellation, so any held copy still cascades
     * to the next person in the queue.
     */
    public function cancel(Reservation $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, Reservation::ACTIVE_STATUSES, true)) {
            return back()->with('error', 'Only a pending, waiting, or ready reservation can be cancelled.');
        }

        $this->reservations->cancel($reservation);

        return back()->with('success', "Reservation for {$reservation->user->name} cancelled.");
    }
}

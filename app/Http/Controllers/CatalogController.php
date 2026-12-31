<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public/member-facing catalog browsing - not under admin/ or member/
 * prefixes because both roles (and guests) can look at the catalog; only
 * borrowing/reserving actions require being an authenticated member.
 */
class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $books = Book::search($request->string('q')->toString())
            ->when($request->string('genre')->toString(), fn ($q, $genre) => $q->where('genre', $genre))
            ->withCount(['copies as available_copies_count' => fn ($q) => $q->where('status', 'available')])
            ->withAvg('reviews', 'rating')
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'books' => $books,
            'q' => $request->string('q')->toString(),
            'genre' => $request->string('genre')->toString(),
            'genres' => Book::query()->distinct()->orderBy('genre')->pluck('genre'),
        ]);
    }

    public function show(Request $request, Book $book): View
    {
        $book->load(['reviews.user']);
        $user = $request->user();

        // Everything the reservation side-panel needs to always show a
        // meaningful state: how full the approved queue is (max 3 per
        // business rule), and whether the current member already has a
        // live request/queue spot for this title.
        $activeQueue = $book->reservations()->whereIn('status', ['waiting', 'ready'])->count();

        $myReservation = $user->isMember()
            ? $book->reservations()
                ->where('user_id', $user->id)
                ->whereIn('status', \App\Models\Reservation::ACTIVE_STATUSES)
                ->first()
            : null;
        $isMember = $user->isMember();

        return view('catalog.show', [
            'book' => $book,
            'activeQueue' => $activeQueue,
            'myReservation' => $myReservation,
            'currentMembershipTierName' => $isMember ? $user->activeMembership?->tier?->name : null,
            'currentBorrowLimit' => $isMember ? $user->currentBorrowLimit() : 0,
            'currentBookCommitments' => $isMember ? $user->currentBookCommitmentCount() : 0,
            'hasActiveMembership' => $isMember && $user->hasActiveMembership(),
        ]);
    }
}

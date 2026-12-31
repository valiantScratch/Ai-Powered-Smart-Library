<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Book $book): RedirectResponse
    {
        $this->authorize('create', [Review::class, $book]);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        // Use the member's most recent loan for this title as the "proof of
        // eligibility" link (the policy already confirmed a verified return).
        $loan = $request->user()->loans()
            ->where('status', 'returned')
            ->whereNotNull('returned_at')
            ->whereHas('bookCopy', fn ($q) => $q->where('book_id', $book->id))
            ->latest('issued_at')
            ->first();

        Review::create([
            'book_id' => $book->id,
            'user_id' => $request->user()->id,
            'loan_id' => $loan?->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return back()->with('success', 'Thanks for your review!');
    }
}

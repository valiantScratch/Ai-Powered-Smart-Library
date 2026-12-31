<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function destroy(Review $review): RedirectResponse
    {
        $book = $review->book;
        $review->delete();

        if ($book) {
            return redirect()->route('catalog.show', $book)
                ->with('success', 'Review deleted.');
        }

        return redirect()->route('admin.books.index')
            ->with('success', 'Review deleted.');
    }
}

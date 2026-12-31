<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manages individual physical copies of a title (adding new stock,
 * marking a copy damaged/withdrawn, removing a copy that was never
 * borrowed). Lost-copy handling lives in the Lost Book module instead,
 * since losing a copy is a business event with its own workflow, not a
 * plain status edit.
 */
class BookCopyController extends Controller
{
    public function store(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $existingCount = $book->copies()->count();

        for ($i = 1; $i <= $validated['quantity']; $i++) {
            BookCopy::create([
                'book_id' => $book->id,
                'copy_code' => BookCopy::formatCopyCode($book->isbn, $existingCount + $i),
                'status' => 'available',
            ]);
        }

        return back()->with('success', "Added {$validated['quantity']} more cop".($validated['quantity'] === 1 ? 'y' : 'ies').' of "'.$book->title.'".');
    }

    public function update(Request $request, Book $book, BookCopy $copy): RedirectResponse
    {
        $validated = $request->validate([
            // Admins may only toggle between these two statuses by hand;
            // on_loan/reserved/lost are set automatically by their
            // respective modules (loans, reservations, lost books).
            'status' => ['required', 'in:available,damaged,withdrawn'],
        ]);

        if (! in_array($copy->status, ['available', 'damaged', 'withdrawn'], true)) {
            return back()->with('error', 'This copy is currently on loan/reserved/lost and cannot be manually changed.');
        }

        $copy->update(['status' => $validated['status']]);

        return back()->with('success', "Copy {$copy->copy_code} marked as {$validated['status']}.");
    }

    public function destroy(Book $book, BookCopy $copy): RedirectResponse
    {
        if ($copy->status !== 'available') {
            return back()->with('error', 'Only an available copy (never borrowed) can be deleted outright.');
        }

        $copy->delete();

        return back()->with('success', "Copy {$copy->copy_code} removed.");
    }
}

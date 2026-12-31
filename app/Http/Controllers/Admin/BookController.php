<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

/**
 * Admin CRUD for book TITLES. Adding/removing individual physical copies
 * of a title is handled separately by BookCopyController, since a copy
 * has its own lifecycle (available/on_loan/lost/etc.) independent of the
 * title's metadata.
 */
class BookController extends Controller
{
    public function index(Request $request): View
    {
        $books = Book::search($request->string('q')->toString())
            ->withCount('copies')
            ->orderBy('title')
            ->paginate(15)
            ->withQueryString();

        return view('admin.books.index', [
            'books' => $books,
            'q' => $request->string('q')->toString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.books.create');
    }

    public function store(StoreBookRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $copyCount = $data['initial_copies'];
        $coverImage = $data['cover_image'] ?? null;
        unset($data['initial_copies']);

        if ($coverImage) {
            $data['cover_image_path'] = $coverImage->store('book-covers', 'public');

            if (! $data['cover_image_path']) {
                throw new RuntimeException('Unable to save the uploaded book cover.');
            }
        }
        unset($data['cover_image']);

        $book = DB::transaction(function () use ($data, $copyCount) {
            $book = Book::create($data);

            // Brand-new title, so copies are simply numbered 1..N.
            for ($number = 1; $number <= $copyCount; $number++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'copy_code' => BookCopy::formatCopyCode($book->isbn, $number),
                    'status' => 'available',
                ]);
            }

            return $book;
        });

        return redirect()->route('admin.books.show', $book)
            ->with('success', "\"{$book->title}\" added with {$copyCount} cop".($copyCount === 1 ? 'y' : 'ies').'.');
    }

    public function show(Book $book): View
    {
        $book->load(['copies' => fn ($q) => $q->orderBy('copy_code')]);

        return view('admin.books.show', ['book' => $book]);
    }

    public function edit(Book $book): View
    {
        return view('admin.books.edit', ['book' => $book]);
    }

    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $data = $request->validated();
        $coverImage = $data['cover_image'] ?? null;
        unset($data['cover_image']);

        if ($coverImage) {
            $oldCoverPath = $book->cover_image_path;
            $newCoverPath = $coverImage->store('book-covers', 'public');

            if (! $newCoverPath) {
                throw new RuntimeException('Unable to save the uploaded book cover.');
            }

            $data['cover_image_path'] = $newCoverPath;
            $book->update($data);

            if ($oldCoverPath) {
                Storage::disk('public')->delete($oldCoverPath);
            }
        } else {
            $book->update($data);
        }

        return redirect()->route('admin.books.show', $book)->with('success', 'Book details updated.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->copies()->where('status', 'on_loan')->exists()) {
            return back()->with('error', 'Cannot remove a title while one of its copies is on loan.');
        }

        $book->delete(); // soft delete: history (loans/reviews) referencing this title is preserved

        return redirect()->route('admin.books.index')->with('success', "\"{$book->title}\" removed from the catalog.");
    }
}

<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;

/**
 * Business rule: "only borrowers can review." Auto-discovered by Laravel
 * for the Review model (App\Models\Review -> App\Policies\ReviewPolicy),
 * even though the ability check is really about the Book being reviewed.
 */
class ReviewPolicy
{
    public function create(User $user, Book $book): bool
    {
        $hasReturnedThisTitle = $user->loans()
            ->where('status', 'returned')
            ->whereNotNull('returned_at')
            ->whereHas('bookCopy', fn ($q) => $q->where('book_id', $book->id))
            ->exists();

        $alreadyReviewed = Review::where('book_id', $book->id)->where('user_id', $user->id)->exists();

        return $hasReturnedThisTitle && ! $alreadyReviewed;
    }
}

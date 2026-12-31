<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Support\Collection;

/**
 * Powers the Demand Analytics Dashboard module. Every method returns a
 * plain query result (no caching/materialized views) - at the data
 * volumes a university library actually has, running these on demand is
 * fast enough and keeps the implementation simple to explain.
 */
class AnalyticsService
{
    /** Titles with the highest total borrow count (all-time, active + returned loans). */
    public function mostBorrowed(int $limit = 10): Collection
    {
        return Book::withCount('loans as loans_count')
            ->orderByDesc('loans_count')
            ->take($limit)
            ->get();
    }

    /** Titles that have attracted the most reservation queue activity (all-time, any status). */
    public function mostReserved(int $limit = 10): Collection
    {
        return Book::withCount('reservations')
            ->orderByDesc('reservations_count')
            ->take($limit)
            ->get();
    }

    /** Titles with the lowest (or zero) borrow count - candidates for weeding/relocation. */
    public function leastUsed(int $limit = 10): Collection
    {
        return Book::withCount('loans as loans_count')
            ->orderBy('loans_count')
            ->take($limit)
            ->get();
    }

    /**
     * Titles worth buying more copies of: every copy is currently out AND
     * at least one member is waiting for it. This is the plain signal a
     * librarian actually needs - high demand outstripping supply - rather
     * than anything more elaborate.
     */
    public function purchaseRecommendations(int $limit = 10): Collection
    {
        return Book::withCount(['reservations as waiting_count' => fn ($q) => $q->where('status', 'waiting')])
            ->withCount(['copies as available_copies_count' => fn ($q) => $q->where('status', 'available')])
            // whereHas/whereDoesntHave rather than HAVING on the subquery
            // aliases: MySQL tolerates a HAVING without GROUP BY, but the
            // SQLite the test suite runs on rejects it outright.
            ->whereHas('reservations', fn ($q) => $q->where('status', 'waiting'))
            ->whereDoesntHave('copies', fn ($q) => $q->where('status', 'available'))
            ->orderByDesc('waiting_count')
            ->take($limit)
            ->get();
    }
}

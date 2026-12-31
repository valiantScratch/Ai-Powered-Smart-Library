<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Title-level metadata (one row per ISBN). Physical, borrowable copies of
 * this title live in BookCopy - see that model for why the two are split.
 */
class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'isbn',
        'title',
        'author',
        'genre',
        'publisher',
        'published_year',
        'description',
        'cover_image_path',
        'market_price',
    ];

    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'market_price' => 'decimal:2',
        ];
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    /** Every loan of any copy of this title, reached through book_copies. */
    public function loans(): HasManyThrough
    {
        return $this->hasManyThrough(Loan::class, BookCopy::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // ---------------------------------------------------------------
    // Derived data
    // ---------------------------------------------------------------

    /**
     * Deliberately NOT a stored column: computing this on demand avoids the
     * classic "denormalized counter drifts out of sync" bug, and at
     * student-project data volumes the extra query cost is irrelevant.
     */
    public function availableCopiesCount(): int
    {
        return $this->copies()->where('status', 'available')->count();
    }

    public function averageRating(): ?float
    {
        return $this->reviews()->avg('rating');
    }

    /**
     * Full-text search across title/author/genre using the FULLTEXT index
     * created in the books migration - this is what powers the catalog
     * search box and keeps search fast without an external search engine.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        // The automated test suite runs against SQLite (see phpunit.xml),
        // which has no MATCH...AGAINST/FULLTEXT support - fall back to a
        // plain LIKE search there so tests don't depend on MySQL.
        if ($query->getConnection()->getDriverName() !== 'mysql') {
            return $query->where(
                fn ($q) => $q->where('title', 'like', "%{$term}%")
                    ->orWhere('author', 'like', "%{$term}%")
                    ->orWhere('genre', 'like', "%{$term}%")
            );
        }

        // Build a BOOLEAN MODE expression like "+harry* +potter*" so each
        // word matches as a prefix. The bound parameter keeps this safe from
        // SQL injection even though it's a raw MATCH...AGAINST expression.
        $boolean = collect(preg_split('/\s+/', $term))
            ->filter()
            ->map(fn (string $word) => '+'.preg_replace('/[+\-<>()~*"@]+/', '', $word).'*')
            ->implode(' ');

        return $query->whereRaw(
            'MATCH(title, author, genre) AGAINST (? IN BOOLEAN MODE)',
            [$boolean]
        );
    }
}

<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The AI Recommendation Engine, implemented as content-based filtering
 * (rule-based/algorithmic, not an LLM call - see project scope decision):
 * score every not-yet-borrowed title by how much its genre/author overlap
 * with what this member has already borrowed, then fall back to overall
 * popularity to fill any remaining slots (and entirely for brand-new
 * members with no borrow history yet - the classic "cold start" problem).
 */
class RecommendationService
{
    public function recommendationsFor(User $user, int $limit = 8): Collection
    {
        $borrowedBooks = Book::whereHas('loans', fn ($q) => $q->where('user_id', $user->id))->get();

        if ($borrowedBooks->isEmpty()) {
            return $this->popular($limit);
        }

        $genres = $borrowedBooks->pluck('genre')->filter()->unique();
        $authors = $borrowedBooks->pluck('author')->filter()->unique();
        $borrowedIds = $borrowedBooks->pluck('id');

        $scored = Book::whereNotIn('id', $borrowedIds)
            ->where(function ($q) use ($genres, $authors) {
                $q->whereIn('genre', $genres)->orWhereIn('author', $authors);
            })
            ->get()
            ->map(fn (Book $book) => [
                'book' => $book,
                // +2 for a genre this member reads, +1 for an author they've
                // read before - genre overlap is weighted higher since it's
                // a broader, more reliable taste signal than a single author.
                'score' => ($genres->contains($book->genre) ? 2 : 0) + ($authors->contains($book->author) ? 1 : 0),
            ])
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('book')
            ->values();

        if ($scored->count() < $limit) {
            $exclude = $borrowedIds->merge($scored->pluck('id'));

            // concat(), NOT merge(): both collections are keyed 0,1,2,... so
            // merge() overwrote the personalised picks with the popular
            // fillers instead of appending them - members with a short
            // borrowing history were shown pure popularity.
            $scored = $scored->concat($this->popular($limit - $scored->count(), $exclude));
        }

        return $scored->values();
    }

    /**
     * Recommendations for a REQUEST typed in the chat ("suggest me some
     * physics books"), answered entirely from our own catalogue.
     *
     * This is what keeps the chatbot useful when the LLM layer is
     * unavailable - free models are rate-limited shared capacity, and
     * "I couldn't reach my knowledge service" is a terrible answer to
     * "recommend me a book" from a system that owns the catalogue.
     *
     * Topic words in the message are scored against every book's genre,
     * title, author and blurb; with no usable topic (a bare "recommend me
     * something") it falls back to the personalised engine above.
     *
     * @return Collection<int, Book>
     */
    public function forRequest(User $user, string $message, int $limit = 4): Collection
    {
        $topics = $this->expand($this->topicWords($message), $message);

        if ($topics === []) {
            return $this->recommendationsFor($user, $limit);
        }

        // The catalogue is small enough (a few hundred titles at most) to
        // score in PHP, which keeps this working identically on MySQL and
        // on the SQLite used by the test suite - no FULLTEXT, no LIKE
        // dialect differences.
        $alreadyOut = $user->loans()->where('status', 'active')
            ->with('bookCopy')
            ->get()
            ->pluck('bookCopy.book_id')
            ->filter()
            ->all();

        $matches = Book::with('copies')
            ->whereNotIn('id', $alreadyOut ?: [0])
            ->get()
            ->map(fn (Book $book) => ['book' => $book, 'score' => $this->topicScore($book, $topics)])
            ->filter(fn (array $row) => $row['score'] > 0)
            // Availability breaks ties: of two equally relevant books,
            // recommend the one the member can walk out with today.
            ->sortByDesc(fn (array $row) => [$row['score'], $row['book']->copies->where('status', 'available')->count()])
            ->take($limit)
            ->pluck('book')
            ->values();

        return $matches->isNotEmpty() ? $matches : $this->recommendationsFor($user, $limit);
    }

    /**
     * Strips the request wrapper ("can you suggest me a good book about...")
     * so only the subject words are left. Anything shorter than 3 letters
     * is dropped - it is never a topic and matches half the catalogue.
     *
     * @return array<int, string>
     */
    private function topicWords(string $message): array
    {
        $noise = [
            'recommend', 'recommendation', 'recommendations', 'suggest', 'suggestion', 'suggestions',
            'book', 'books', 'title', 'titles', 'read', 'reading', 'something', 'anything', 'else',
            'give', 'show', 'find', 'want', 'need', 'like', 'love', 'looking', 'look', 'please',
            'good', 'great', 'best', 'nice', 'interesting', 'popular', 'new', 'more', 'another',
            'some', 'any', 'few', 'top', 'list', 'about', 'for', 'from', 'with', 'that', 'this',
            'the', 'a', 'an', 'and', 'or', 'of', 'on', 'in', 'to', 'me', 'my', 'i', 'you', 'your',
            'can', 'could', 'would', 'should', 'do', 'does', 'is', 'are', 'am', 'what', 'which',
            'have', 'has', 'got', 'next', 'similar', 'related', 'kind', 'type', 'sort', 'please',
        ];

        $words = preg_split('/[^a-z0-9]+/', strtolower($message), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            fn (string $word) => strlen($word) >= 3 && ! in_array($word, $noise, true)
        )));
    }

    /**
     * Members ask for subjects; a catalogue is filed by genre, and the two
     * rarely use the same word. "Recommend me a programming book" found
     * nothing at all here, because the shelf it wants is called "Computer
     * Science" - so each subject word also searches for the vocabulary the
     * catalogue actually uses.
     *
     * Keys with a space are matched against the whole message, since the
     * word splitter would have torn them apart.
     */
    private const SUBJECT_SYNONYMS = [
        'programming' => ['computer science', 'code', 'software', 'algorithm'],
        'coding' => ['computer science', 'code', 'software'],
        'software' => ['computer science', 'code'],
        'computer' => ['computer science', 'code', 'algorithm'],
        'algorithm' => ['computer science', 'algorithm'],
        'ai' => ['computer science', 'algorithm'],
        'machine learning' => ['computer science', 'algorithm', 'mathematics'],
        'data' => ['computer science', 'mathematics', 'statistic'],
        'math' => ['mathematics'],
        'maths' => ['mathematics'],
        'statistics' => ['mathematics'],
        'calculus' => ['mathematics'],
        'algebra' => ['mathematics'],
        'quantum' => ['physics'],
        'relativity' => ['physics'],
        'astronomy' => ['physics', 'universe', 'cosmo'],
        'space' => ['physics', 'universe', 'cosmo'],
        'universe' => ['physics', 'cosmo'],
        // Not 'computer science': the literal word already matches that
        // shelf, and listing it again would let one genre take every slot.
        'science' => ['physics', 'biology'],
        'genetics' => ['biology', 'gene'],
        'evolution' => ['biology', 'gene'],
        'life' => ['biology'],
        'war' => ['history'],
        'civilisation' => ['history'],
        'civilization' => ['history'],
        'past' => ['history'],
        'startup' => ['business', 'economics'],
        'management' => ['business'],
        'marketing' => ['business'],
        'money' => ['economics', 'business', 'finance'],
        'finance' => ['economics', 'business'],
        'economy' => ['economics'],
        'ethics' => ['philosophy'],
        'logic' => ['philosophy', 'mathematics'],
        'meaning of life' => ['philosophy'],
        'novel' => ['literature', 'fiction'],
        'fiction' => ['literature'],
        'story' => ['literature', 'fiction'],
        'stories' => ['literature', 'fiction'],
        'classic' => ['literature'],
        'poetry' => ['literature'],
        'mechanical' => ['engineering'],
        'electrical' => ['engineering'],
        'building' => ['engineering'],
    ];

    /**
     * Adds the catalogue's own vocabulary, and the singular of any plural
     * the member typed ("algorithms" -> "algorithm"), to the words worth
     * searching for.
     *
     * @param  array<int, string>  $topics
     * @return array<int, string>
     */
    private function expand(array $topics, string $message): array
    {
        $message = strtolower($message);
        $terms = $topics;

        foreach ($topics as $topic) {
            // "novels" should search the same shelves as "novel". Words
            // that merely end in s ("physics", "mathematics") are left
            // alone - chopping those produces nonsense.
            if (strlen($topic) > 4 && str_ends_with($topic, 's')
                && ! preg_match('/(ss|us|is|ics)$/', $topic)) {
                $terms[] = substr($topic, 0, -1);
            }
        }

        foreach (self::SUBJECT_SYNONYMS as $subject => $synonyms) {
            $mentioned = str_contains($subject, ' ')
                ? str_contains($message, $subject)
                : in_array($subject, $terms, true);

            if ($mentioned) {
                $terms = array_merge($terms, $synonyms);
            }
        }

        return array_values(array_unique($terms));
    }

    /**
     * Genre is the strongest signal ("physics" should surface the Physics
     * shelf), then title and author, then the blurb.
     *
     * @param  array<int, string>  $topics
     */
    private function topicScore(Book $book, array $topics): int
    {
        $score = 0;

        $fields = [
            5 => (string) $book->genre,
            4 => (string) $book->title,
            3 => (string) $book->author,
            1 => (string) $book->description,
        ];

        foreach ($topics as $topic) {
            foreach ($fields as $weight => $value) {
                if ($value !== '' && str_contains(strtolower($value), $topic)) {
                    $score += $weight;

                    // One hit per book field per topic word - a blurb that
                    // says "physics" ten times is not ten times more relevant.
                    break;
                }
            }
        }

        return $score;
    }

    /** Overall most-borrowed titles - the cold-start fallback for members with no history yet. */
    public function popular(int $limit = 8, ?Collection $excludeIds = null): Collection
    {
        return Book::when($excludeIds, fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->withCount('loans as loans_count')
            ->orderByDesc('loans_count')
            ->take($limit)
            ->get();
    }
}

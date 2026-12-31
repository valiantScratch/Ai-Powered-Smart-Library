<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Support\Collection;

/**
 * Turns a chatbot answer into the structured "blocks" the chat widget
 * renders: book cards, status rows, action buttons.
 *
 * Two sources feed this:
 *
 * - the rule-based intents, which build their blocks directly from the
 *   member's own database rows (see ChatbotIntentResolver);
 * - the LLM, which can only give us prose. fromText() below pulls the
 *   book recommendations back out of that prose and, crucially, re-matches
 *   each title against OUR catalogue - so a recommendation card shows real
 *   live availability and links to the real catalogue page, instead of
 *   whatever the model happened to assert.
 *
 * Every block set is paired with a plain-text version by the caller, which
 * stays the canonical record and the LLM's conversation context.
 */
class ChatbotPresenter
{
    /** Titles the model listed that we don't stock are still shown - just marked as such. */
    private ?Collection $catalogue = null;

    // ---------------------------------------------------------------
    // Block builders
    // ---------------------------------------------------------------

    public static function text(string $text): array
    {
        return ['type' => 'text', 'text' => $text];
    }

    /** @param array<int, array> $items */
    public static function books(array $items, string $heading = ''): array
    {
        return ['type' => 'books', 'heading' => $heading, 'items' => $items];
    }

    /** @param array<int, array{title: string, meta?: string, badge?: string, tone?: string}> $items */
    public static function list(array $items, string $heading = ''): array
    {
        return ['type' => 'list', 'heading' => $heading, 'items' => $items];
    }

    /** @param array<int, array{label: string, url: string, style?: string}> $items */
    public static function actions(array $items): array
    {
        return ['type' => 'actions', 'items' => $items];
    }

    /** A single headline figure, such as an outstanding balance. */
    public static function stat(string $label, string $value, string $tone = 'primary', string $caption = ''): array
    {
        return ['type' => 'stat', 'label' => $label, 'value' => $value, 'tone' => $tone, 'caption' => $caption];
    }

    // ---------------------------------------------------------------
    // Catalogue lookup
    // ---------------------------------------------------------------

    /**
     * Builds a book card from a title/author the LLM mentioned, enriched
     * with live catalogue data when we actually stock it.
     */
    public function bookCard(string $title, string $author = '', string $reason = ''): array
    {
        $book = $this->matchInCatalogue($title);

        if (! $book) {
            return [
                'title' => $title,
                'author' => $author,
                'genre' => '',
                'reason' => $reason,
                'in_catalogue' => false,
                'available' => 0,
                'copies' => 0,
                'url' => null,
            ];
        }

        $copies = $book->copies->count();
        $available = $book->copies->where('status', 'available')->count();

        return [
            // Prefer OUR spelling of the title/author over the model's.
            'title' => $book->title,
            'author' => $book->author,
            'genre' => $book->genre ?? '',
            'reason' => $reason,
            'in_catalogue' => true,
            'available' => $available,
            'copies' => $copies,
            'url' => route('catalog.show', $book),
        ];
    }

    /**
     * Matches a title the model wrote against the catalogue. Exact
     * (normalised) match first, then a containment match, because models
     * habitually add or drop a subtitle - "Sapiens" vs "Sapiens: A Brief
     * History of Humankind".
     */
    private function matchInCatalogue(string $title): ?Book
    {
        $needle = $this->normalise($title);

        if ($needle === '') {
            return null;
        }

        $catalogue = $this->catalogue();

        $exact = $catalogue->first(fn (Book $b) => $this->normalise($b->title) === $needle);

        if ($exact) {
            return $exact;
        }

        return $catalogue->first(function (Book $b) use ($needle) {
            $haystack = $this->normalise($b->title);

            // Guard against absurdly short needles matching everything.
            return strlen($needle) >= 6
                && (str_contains($haystack, $needle) || str_contains($needle, $haystack));
        });
    }

    private function normalise(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/^(the|a|an)\s+/', '', $value);
        $value = preg_replace('/[^a-z0-9 ]/', '', $value);

        return trim(preg_replace('/\s+/', ' ', $value));
    }

    /**
     * Every book of OURS that the given text names anywhere - in a bullet,
     * mid-sentence, in a paragraph of prose, it doesn't matter.
     *
     * fromText() only recognises books on a line of their own, which is
     * fine when the model follows the requested format. When it doesn't -
     * and a model that has been shown a few prose replies as conversation
     * context very often doesn't - this is what still finds the titles, so
     * a recommendation renders as cards either way.
     *
     * @return array<int, array> book cards, in the order they appear
     */
    public function mentionedBooks(string $text, int $limit = 4): array
    {
        $haystack = $this->normalise($text);

        if ($haystack === '') {
            return [];
        }

        $found = [];

        foreach ($this->catalogue() as $book) {
            foreach ($this->titleVariants($book->title) as $variant) {
                // Whole-word match: "It" or "Dune" must not be found inside
                // another word.
                if (! preg_match('/\b'.preg_quote($variant, '/').'\b/', $haystack, $m, PREG_OFFSET_CAPTURE)) {
                    continue;
                }

                $found[$book->id] = ['at' => $m[0][1], 'book' => $book];

                break;
            }
        }

        usort($found, fn (array $a, array $b) => $a['at'] <=> $b['at']);

        return array_map(
            fn (array $row) => $this->bookCard($row['book']->title, $row['book']->author),
            array_slice($found, 0, $limit)
        );
    }

    /**
     * The forms a model might use for one of our titles: the full title,
     * and the part before a subtitle ("Sapiens: A Brief History of
     * Humankind" is nearly always just "Sapiens" in an answer).
     *
     * @return array<int, string>
     */
    private function titleVariants(string $title): array
    {
        $variants = [$this->normalise($title)];

        if (str_contains($title, ':')) {
            $variants[] = $this->normalise(strstr($title, ':', true));
        }

        return array_values(array_filter(
            array_unique($variants),
            // Shorter than this and a "title" is a common word that would
            // match half the answers we ever send.
            fn (string $variant) => strlen($variant) >= 4
        ));
    }

    /** @return Collection<int, Book> */
    private function catalogue(): Collection
    {
        return $this->catalogue ??= Book::with('copies')->get();
    }

    // ---------------------------------------------------------------
    // Parsing an LLM answer
    // ---------------------------------------------------------------

    /**
     * Splits a free-text LLM answer into blocks: runs of book lines become
     * card groups, runs of other bullets/steps become rows, and the rest
     * stays prose.
     *
     * This is deliberately forgiving. Every model formats differently -
     * swap the model in Admin -> AI Settings and the same question comes
     * back as bullets, or a numbered list, or a markdown table - and the
     * member should never see the difference. Whatever shape arrives, it
     * comes out as the same tidy cards and rows.
     *
     * @return array<int, array>
     */
    public function fromText(string $text): array
    {
        $blocks = [];
        $paragraph = [];
        $books = [];
        $items = [];
        $heading = null;

        // A short line ending in ":" ("Three you might like:") labels what
        // comes next, so it is held back and used as that block's heading
        // instead of sitting above it as a stray line of prose. It survives
        // a blank line in between, because models put one there as often as
        // not.
        $takeHeading = function () use (&$heading) {
            $used = $heading ?? '';
            $heading = null;

            return $used;
        };

        $flushParagraph = function () use (&$paragraph, &$blocks, $takeHeading) {
            $joined = trim(implode("\n", $paragraph));
            $paragraph = [];

            if ($joined === '') {
                return;
            }

            if ($label = $takeHeading()) {
                $joined = $label."\n".$joined;
            }

            $blocks[] = self::text($joined);
        };

        $flushBooks = function () use (&$books, &$blocks, $takeHeading) {
            $run = $books;
            $books = [];

            // A single bullet is more likely a stray sentence than a
            // recommendation list - only promote a real run to cards.
            if (count($run) >= 2) {
                $blocks[] = self::books($run, $takeHeading());

                return;
            }

            if (count($run) === 1) {
                $b = $run[0];
                $line = '- '.$b['title'].($b['author'] ? ' by '.$b['author'] : '').($b['reason'] ? ' - '.$b['reason'] : '');

                $blocks[] = self::text(trim($takeHeading()."\n".$line));
            }
        };

        $flushItems = function () use (&$items, &$blocks, $takeHeading) {
            $run = $items;
            $items = [];

            if (count($run) >= 2) {
                $blocks[] = self::list($run, $takeHeading());

                return;
            }

            if (count($run) === 1) {
                $line = '- '.$run[0]['title'].($run[0]['meta'] ? ' - '.$run[0]['meta'] : '');

                $blocks[] = self::text(trim($takeHeading()."\n".$line));
            }
        };

        $flushRuns = function () use ($flushBooks, $flushItems, $flushParagraph) {
            $flushBooks();
            $flushItems();
            $flushParagraph();
        };

        foreach (preg_split('/\R/', $text) as $line) {
            $line = rtrim($line);

            if (trim($line) === '') {
                $flushRuns();

                continue;
            }

            // "| Title | Author | Why |" and "|-----|-----|" carry no
            // content - the rows under them do.
            if ($this->isTableNoise($line)) {
                continue;
            }

            if ($parsed = $this->parseBookLine($line)) {
                $flushItems();
                $flushParagraph();
                $books[] = $this->bookCard($parsed['title'], $parsed['author'], $parsed['reason']);

                continue;
            }

            if ($item = $this->parseListLine($line)) {
                $flushBooks();
                $flushParagraph();
                $items[] = $item;

                continue;
            }

            $flushBooks();
            $flushItems();

            if ($paragraph === [] && $heading === null && $this->isHeading($line)) {
                $heading = trim($line);

                continue;
            }

            $paragraph[] = $line;
        }

        $flushRuns();

        // A label with nothing after it is just a line of text.
        if ($heading !== null) {
            $blocks[] = self::text($heading);
        }

        return $blocks ?: [self::text($text)];
    }

    /** "Three you might like:" - a label for the block that follows it. */
    private function isHeading(string $line): bool
    {
        $line = trim($line);

        return str_ends_with($line, ':') && mb_strlen($line) <= 70 && ! str_contains($line, '. ');
    }

    /**
     * Recognises the shapes models actually produce for a recommendation:
     *
     *   - Title | Author | why it fits          (the format we ask for)
     *   | Title | Author | why it fits |        (a markdown table row)
     *   - Title by Author - why it fits
     *   1. Title by Author: why it fits
     *   - "Title" (Author) - why it fits
     *
     * @return array{title: string, author: string, reason: string}|null
     */
    private function parseBookLine(string $line): ?array
    {
        $body = $this->stripBullet($line);

        // A markdown table row - models fall back to tables constantly when
        // asked for several fields per item, whatever the prompt says.
        if ($body === null && preg_match('/^\s*\|(.+)\|\s*$/', $line, $row)) {
            $cells = array_values(array_filter(array_map('trim', explode('|', $row[1])), fn ($c) => $c !== ''));

            // The header row ("| Title | Author | Why |") is not a book.
            if (count($cells) >= 2 && ! $this->isTableHeader($cells)) {
                return [
                    'title' => $this->cleanTitle($cells[0]),
                    'author' => $cells[1] ?? '',
                    'reason' => $cells[2] ?? '',
                ];
            }
        }

        if ($body === null || $body === '') {
            return null;
        }

        // Pipe-delimited: the format the system prompt asks for.
        if (str_contains($body, '|')) {
            $parts = array_map('trim', explode('|', $body));

            return [
                'title' => $this->cleanTitle($parts[0]),
                'author' => $parts[1] ?? '',
                'reason' => $parts[2] ?? '',
            ];
        }

        // "Title by Author - reason" / "Title by Author: reason"
        if (preg_match('/^(.+?)\s+by\s+(.+?)(?:\s*[-–—:]\s*(.*))?$/iu', $body, $m)
            && $this->looksLikeAuthor($m[2])) {
            return [
                'title' => $this->cleanTitle($m[1]),
                'author' => trim($m[2]),
                'reason' => trim($m[3] ?? ''),
            ];
        }

        // "Title (Author) - reason" / "\"Title\" (Author): reason"
        if (preg_match('/^(.+?)\s*\(([^)]+)\)(?:\s*[-–—:]\s*(.*))?$/u', $body, $m)
            && $this->looksLikeAuthor($m[2])) {
            return [
                'title' => $this->cleanTitle($m[1]),
                'author' => trim($m[2]),
                'reason' => trim($m[3] ?? ''),
            ];
        }

        // A quoted title is unambiguous even with no author at all:
        // "Dune" - a desert epic
        if (preg_match('/^["“](.+?)["”](?:\s*[-–—:,]\s*(.*))?$/u', $body, $m)) {
            return [
                'title' => $this->cleanTitle($m[1]),
                'author' => '',
                'reason' => trim($m[2] ?? ''),
            ];
        }

        return null;
    }

    /**
     * A non-book bullet or numbered step, turned into a row. Splitting on
     * the first " - " or ": " gives the row a title and a caption, which is
     * what makes a list of steps read as a list rather than a paragraph.
     *
     * @return array{title: string, meta: string}|null
     */
    private function parseListLine(string $line): ?array
    {
        $body = $this->stripBullet($line);

        if ($body === null || $body === '') {
            return null;
        }

        if (preg_match('/^(.{3,60}?)\s*(?:[-–—]\s+|:\s+)(.+)$/u', $body, $m)) {
            return ['title' => trim($m[1]), 'meta' => trim($m[2])];
        }

        return ['title' => $body, 'meta' => ''];
    }

    /** The text after a "-", "*", "1." or "1)" marker; null when the line has none. */
    private function stripBullet(string $line): ?string
    {
        if (! preg_match('/^\s*(?:[-*•·–—]|\d+[.)])\s+(.*)$/u', $line, $m)) {
            return null;
        }

        return trim($m[1]);
    }

    /** @param array<int, string> $cells */
    private function isTableHeader(array $cells): bool
    {
        $first = strtolower(trim($cells[0]));

        return in_array($first, ['title', 'book', 'name', 'book title', '#'], true);
    }

    /** A markdown table's header row or its |---|---| separator - structure, not content. */
    private function isTableNoise(string $line): bool
    {
        if (! preg_match('/^\s*\|(.+)\|\s*$/', $line, $row)) {
            return false;
        }

        if (preg_match('/^[\s:|-]+$/', $row[1])) {
            return true;
        }

        $cells = array_values(array_filter(array_map('trim', explode('|', $row[1])), fn ($c) => $c !== ''));

        return $cells !== [] && $this->isTableHeader($cells);
    }

    /**
     * Guards the loose "X by Y" shape against ordinary sentences ("Return
     * books by the due date - it earns points"), which would otherwise turn
     * a piece of advice into a book card. A real author is one to four
     * words and at least one of them is a capitalised name.
     */
    private function looksLikeAuthor(string $candidate): bool
    {
        $candidate = trim($candidate);

        if ($candidate === '' || mb_strlen($candidate) > 60) {
            return false;
        }

        $words = preg_split('/\s+/', $candidate);

        return count($words) <= 4 && preg_match('/^\p{Lu}/u', $candidate) === 1;
    }

    private function cleanTitle(string $title): string
    {
        return trim($title, " \t\"'“”‘’*");
    }
}

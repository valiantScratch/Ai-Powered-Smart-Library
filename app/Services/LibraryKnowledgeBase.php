<?php

namespace App\Services;

use App\Models\MembershipTier;
use Illuminate\Support\Collection;

/**
 * The library's own knowledge base: every rule, policy and "how do I..."
 * this library actually operates by, written once, in one place.
 *
 * It exists because the chatbot used to depend on an external LLM for
 * anything that wasn't a database lookup. Free OpenRouter models are shared
 * capacity, so a rate-limited minute turned every policy question into
 * "I couldn't reach my knowledge service" - the bot looked broken while it
 * was actually holding all the answers itself.
 *
 * Two consumers:
 *
 * 1. ChatbotIntentResolver - a confident match is answered STRAIGHT FROM
 *    HERE: instant, free, always available, and guaranteed to match what
 *    the system really does.
 * 2. OpenRouterChatService - the top-scoring articles are injected into the
 *    system prompt as grounding, so when the LLM does answer an open
 *    question it quotes this library's real rules instead of inventing
 *    plausible-sounding library policy.
 *
 * Articles carry both prose (`text`, the canonical record and the LLM's
 * context) and structure (`bullets` / `actions`) so the widget can render
 * them as rows and buttons - see ChatbotPresenter.
 */
class LibraryKnowledgeBase
{
    /**
     * Score a question must reach before we answer from the knowledge base
     * instead of passing it to the LLM. One keyword hit scores 2, so this
     * means "at least one keyword we deliberately chose for this article".
     * Keeping the keyword lists specific is what stops that from hijacking
     * open questions - a generic word like "book" is never a keyword.
     */
    private const CONFIDENT_SCORE = 2;

    /** Words that carry no topic signal and would otherwise match everything. */
    private const STOPWORDS = [
        'a', 'an', 'the', 'i', 'me', 'my', 'you', 'your', 'we', 'is', 'are', 'am', 'do', 'does',
        'did', 'can', 'could', 'should', 'would', 'will', 'to', 'of', 'in', 'on', 'for', 'from',
        'and', 'or', 'if', 'it', 'this', 'that', 'what', 'how', 'when', 'where', 'why', 'who',
        'get', 'got', 'be', 'been', 'have', 'has', 'had', 'please', 'tell', 'about', 'any', 'some',
    ];

    /** @var Collection<int, array>|null */
    private ?Collection $articles = null;

    // ---------------------------------------------------------------
    // Lookup
    // ---------------------------------------------------------------

    /**
     * The best-matching article for a question, or null when nothing in the
     * knowledge base is a confident enough answer.
     *
     * @return array{id: string, title: string, text: string, bullets: array, actions: array, score: int}|null
     */
    public function find(string $question, int $minimumScore = self::CONFIDENT_SCORE): ?array
    {
        $best = $this->rank($question)->first();

        return $best && $best['score'] >= $minimumScore ? $best : null;
    }

    /**
     * A specific article by id, for the rule-based intents that answer the
     * same question from a keyword match ("how do I reserve a book") - they
     * read the policy from here so the two can never drift apart.
     *
     * @return array{id: string, title: string, text: string, bullets: array, actions: array}
     */
    public function article(string $id): array
    {
        $article = $this->articles()->firstWhere('id', $id);

        if (! $article) {
            throw new \InvalidArgumentException("Unknown knowledge base article [{$id}].");
        }

        return $article;
    }

    /**
     * Articles ordered by how well they answer the question, best first.
     * Only articles that matched at all are returned.
     *
     * @return Collection<int, array>
     */
    public function rank(string $question): Collection
    {
        $normalised = $this->normalise($question);
        $words = $this->words($normalised);

        return $this->articles()
            ->map(function (array $article) use ($normalised, $words) {
                $article['score'] = $this->score($article, $normalised, $words);

                return $article;
            })
            ->filter(fn (array $article) => $article['score'] > 0)
            ->sortByDesc('score')
            ->values();
    }

    /**
     * The knowledge base as grounding text for the LLM's system prompt: the
     * articles most relevant to this question first, then the rest, trimmed
     * to a sane number so the prompt stays small.
     */
    public function contextFor(string $question, int $limit = 6): string
    {
        $relevant = $this->rank($question)->take($limit);

        if ($relevant->count() < $limit) {
            $ids = $relevant->pluck('id')->all();

            $relevant = $relevant->concat(
                $this->articles()
                    ->reject(fn (array $a) => in_array($a['id'], $ids, true))
                    ->take($limit - $relevant->count())
            );
        }

        return $relevant
            ->map(fn (array $article) => $article['title'].': '.$article['text'])
            ->implode("\n");
    }

    /**
     * Renders an article as chat blocks: the answer, its key points as rows,
     * and buttons straight to the page where the member does the thing.
     *
     * @return array<int, array>
     */
    public function blocksFor(array $article): array
    {
        return array_values(array_filter([
            ChatbotPresenter::text($article['text']),
            $article['bullets'] ? ChatbotPresenter::list($article['bullets']) : null,
            $article['actions'] ? ChatbotPresenter::actions($article['actions']) : null,
        ]));
    }

    /** The topics the knowledge base covers, for the "what can you ask me" answer. */
    public function topics(): Collection
    {
        return $this->articles()->pluck('title');
    }

    // ---------------------------------------------------------------
    // Scoring
    // ---------------------------------------------------------------

    /**
     * Multi-word phrases are worth their length (matching "how do i renew"
     * is far stronger evidence than matching "renew"), so a real question
     * clears the threshold while a passing mention of one keyword does not.
     *
     * @param  array<int, string>  $words
     */
    private function score(array $article, string $normalised, array $words): int
    {
        $score = 0;

        foreach ($article['keywords'] as $keyword) {
            $keyword = $this->normalise($keyword);
            $length = count(explode(' ', $keyword));

            if ($length > 1) {
                if (str_contains($normalised, $keyword)) {
                    $score += $length + 1;
                }

                continue;
            }

            if (in_array($this->singular($keyword), $words, true)) {
                $score += 2;
            }
        }

        return $score;
    }

    /**
     * Crude but sufficient de-pluralising, so an article keyed on "email"
     * still answers "what emails do you send?". A real stemmer would be
     * overkill for a fixed list of hand-written keywords.
     */
    private function singular(string $word): string
    {
        return strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss')
            ? substr($word, 0, -1)
            : $word;
    }

    private function normalise(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9 ]/', ' ', $value);

        return trim(preg_replace('/\s+/', ' ', $value));
    }

    /** @return array<int, string> */
    private function words(string $normalised): array
    {
        return array_values(array_map(
            fn (string $word) => $this->singular($word),
            array_diff(array_filter(explode(' ', $normalised)), self::STOPWORDS)
        ));
    }

    // ---------------------------------------------------------------
    // The knowledge base itself
    // ---------------------------------------------------------------

    /**
     * Every article. Kept as data rather than a database table on purpose:
     * these are the rules the CODE implements (fine brackets, queue length),
     * so they belong next to the code and change with it -
     * a table would let the two drift apart silently.
     *
     * @return Collection<int, array>
     */
    private function articles(): Collection
    {
        return $this->articles ??= collect($this->definitions())
            ->map(fn (array $article) => $article + ['bullets' => [], 'actions' => []]);
    }

    /** @return array<int, array> */
    private function definitions(): array
    {
        return [
            [
                'id' => 'borrowing',
                'title' => 'Borrowing a book',
                'keywords' => [
                    'how do i borrow', 'how to borrow', 'issue a book', 'take a book out',
                    'borrow', 'borrowing', 'checkout', 'check out', 'loan period', 'how long can i keep',
                ],
                'text' => 'To borrow a book, find it in the Catalogue and take it to the library desk - a librarian issues '
                    .'the copy to you and it appears under "My Books" with its due date. '.$this->tierSentence()
                    .' If every copy is out, reserve the title instead and you will be told when one is free.',
                'bullets' => [
                    ['title' => '1. Find the title', 'meta' => 'Catalogue → search by title, author or genre'],
                    ['title' => '2. Check the shelf count', 'meta' => 'the book page shows how many copies are available'],
                    ['title' => '3. Collect it at the desk', 'meta' => 'a librarian issues the copy to your account'],
                    ['title' => '4. Watch your due date', 'meta' => 'it is shown on My Books and emailed to you'],
                ],
                'actions' => [
                    ['label' => 'Browse the catalogue', 'url' => route('catalog.index'), 'style' => 'primary'],
                    ['label' => 'My books', 'url' => route('member.loans.index')],
                ],
            ],
            [
                'id' => 'returning',
                'title' => 'Returning and renewing',
                'keywords' => [
                    'how do i return', 'return a book', 'give back', 'bring back', 'return',
                    'renew a book', 'extend my loan', 'extend the due date', 'keep it longer', 'renewal of a loan',
                ],
                'text' => 'Return a book by handing the copy back at the library desk - a librarian records the return, '
                    .'the copy goes back on the shelf and any late fine is raised automatically at that moment. '
                    .'Loans are not extended online: if you need a title for longer, bring it in and ask the librarian, '
                    .'and if someone is waiting in that title\'s reservation queue it has to go to them next.',
                'bullets' => [
                    ['title' => 'Where', 'meta' => 'the library desk - returns are recorded by staff'],
                    ['title' => 'Late?', 'meta' => 'the fine is calculated and added the moment the return is recorded'],
                    ['title' => 'Need longer?', 'meta' => 'ask at the desk; not possible if someone has reserved it'],
                ],
                'actions' => [['label' => 'My books', 'url' => route('member.loans.index')]],
            ],
            [
                'id' => 'fines',
                'title' => 'Late fines',
                'keywords' => [
                    'how much is the fine', 'fine rate', 'how are fines calculated', 'late fee', 'late fine',
                    'overdue charge', 'fine', 'fines', 'penalty', 'overdue',
                ],
                'text' => 'Late fines are graduated, like tax brackets: 5 Tk/day for days 1-3 late, 10 Tk/day for days 4-10, '
                    .'and 20 Tk/day from day 11 onward - so 12 days late is (3x5) + (7x10) + (2x20) = 125 Tk. '
                    .'Fines are raised automatically when a late book is returned and are paid online from the My Fines page. '
                    .'Library staff can review and adjust or waive an unpaid fine; the member can see the updated status in My Fines.',
                'bullets' => [
                    ['title' => 'Days 1-3 late', 'meta' => '5 Tk per day'],
                    ['title' => 'Days 4-10 late', 'meta' => '10 Tk per day'],
                    ['title' => 'Day 11 onward', 'meta' => '20 Tk per day'],
                    ['title' => 'Paying', 'meta' => 'unpaid fines are paid online from My Fines; staff can review adjustments or waivers'],
                ],
                'actions' => [['label' => 'My fines', 'url' => route('member.fines.index'), 'style' => 'danger']],
            ],
            [
                'id' => 'reservations',
                'title' => 'Reservations and the waiting queue',
                'keywords' => [
                    'how do i reserve', 'how to reserve', 'reserve a book', 'hold a book', 'waiting list',
                    'reservation', 'reserve', 'queue', 'pickup window', 'pickup deadline',
                ],
                'text' => 'Open a book in the Catalogue and click "Reserve This Book". A librarian reviews the request: if a copy '
                    .'is on the shelf it is held for you and your reservation becomes Ready; otherwise you join that title\'s '
                    .'waiting queue, which holds at most 3 people. Once a copy is held, collect it by the next 8:00 PM closing '
                    .'time or it passes to the next person in line. You can hold one active reservation per title.',
                'bullets' => [
                    ['title' => 'Request it', 'meta' => 'the book page → "Reserve This Book"'],
                    ['title' => 'A librarian approves', 'meta' => 'a free copy is held for you straight away'],
                    ['title' => 'Or you queue', 'meta' => 'maximum 3 people waiting per title'],
                    ['title' => 'Collect by local closing', 'meta' => 'pickup deadline is the next 8:00 PM'],
                ],
                'actions' => [
                    ['label' => 'My reservations', 'url' => route('member.reservations.index')],
                    ['label' => 'Browse the catalogue', 'url' => route('catalog.index')],
                ],
            ],
            [
                'id' => 'membership',
                'title' => 'Membership plans',
                'keywords' => [
                    'membership plan', 'how do i upgrade', 'change my plan', 'buy a plan', 'subscription',
                    'membership', 'plan', 'tier', 'upgrade', 'downgrade',
                ],
                'text' => 'Plans are bought by members themselves from the Membership page - there is no approval step and nothing '
                    .'is paid at the desk. '.$this->tierListSentence().' A free plan starts instantly; a paid plan starts the moment '
                    .'your online payment clears. New accounts get the free Basic plan automatically.',
                'actions' => [['label' => 'Membership plans', 'url' => route('member.membership.index'), 'style' => 'primary']],
            ],
            [
                'id' => 'auto_renewal',
                'title' => 'Auto-Renewal',
                'keywords' => [
                    'auto renewal', 'auto renew', 'automatic renewal', 'renew my membership', 'membership expires',
                    'will i be charged', 'recurring payment', 'autorenew',
                ],
                'text' => 'The free Basic plan stays active automatically and has no expiry date or renewal switch. Paid plans have '
                    .'an Auto-Renewal switch on your Membership page. When a paid plan reaches its expiry date, your account '
                    .'moves to Basic until payment is completed. If Auto-Renewal is ON, we email a renewal invoice once; nothing '
                    .'is ever charged automatically and you complete the payment yourself.',
                'bullets' => [
                    ['title' => 'Basic', 'meta' => 'stays active automatically with no expiry or renewal date'],
                    ['title' => 'Renewal due', 'meta' => 'paid plan changes to Basic until payment is completed'],
                    ['title' => 'Auto-Renewal ON', 'meta' => 'one invoice is emailed on the expiry date'],
                    ['title' => 'No card stored', 'meta' => 'you complete every payment yourself'],
                ],
                'actions' => [['label' => 'Membership settings', 'url' => route('member.membership.index')]],
            ],
            [
                'id' => 'lost_books',
                'title' => 'Lost or damaged books',
                'keywords' => [
                    'lost book', 'lost my book', 'i lost', 'report lost', 'damaged book', 'ruined the book',
                    'replacement cost', 'lose a book', 'cant find the book',
                    'lost', 'lose', 'losing', 'misplaced', 'stolen', 'damaged', 'torn',
                ],
                'text' => 'Report it from My Books → "Report Lost" on that book. Staff then set the resolution: either you replace '
                    .'the book with another copy of the same title, which closes the case immediately, or you pay its market price '
                    .'plus a 20% processing charge. A charge is paid online from the Lost Books page, and the case is only closed '
                    .'once that payment goes through.',
                'bullets' => [
                    ['title' => '1. Report it', 'meta' => 'My Books → find the book → "Report Lost"'],
                    ['title' => '2. Staff choose the resolution', 'meta' => 'replace the title, or pay for it'],
                    ['title' => '3. Pay online if charged', 'meta' => 'market price + 20% processing charge'],
                ],
                'actions' => [
                    ['label' => 'My books', 'url' => route('member.loans.index')],
                    ['label' => 'Lost books', 'url' => route('member.lost-books.index')],
                ],
            ],
            [
                'id' => 'payments',
                'title' => 'Paying online',
                'keywords' => [
                    'how do i pay', 'how to pay', 'payment method', 'pay online', 'payment history', 'receipt',
                    'invoice', 'refund', 'payment', 'bkash', 'gateway',
                ],
                'text' => 'Every payment here is online, through the SSLCommerz gateway - membership plans from the Membership page, '
                    .'fines from My Fines, lost-book charges from Lost Books. Nothing is settled in cash at the desk. Each attempt '
                    .'is recorded under Payments with its status, so you can re-open an unfinished payment or check a receipt there. '
                    .'A payment only counts once the gateway confirms it, so a cancelled or failed attempt changes nothing.',
                'bullets' => [
                    ['title' => 'Membership plans', 'meta' => 'bought and renewed from the Membership page'],
                    ['title' => 'Fines', 'meta' => 'paid from My Fines'],
                    ['title' => 'Lost-book charges', 'meta' => 'paid from Lost Books'],
                    ['title' => 'History and receipts', 'meta' => 'every attempt is listed under Payments'],
                ],
                'actions' => [['label' => 'My payments', 'url' => route('payments.index')]],
            ],
            [
                'id' => 'catalogue',
                'title' => 'Finding a book in the catalogue',
                'keywords' => [
                    // Deliberately NOT 'genre' or 'author': they belong to
                    // half the reading questions the LLM should be answering.
                    'how do i search', 'search the catalogue', 'find a book', 'look up a book',
                    'catalogue', 'catalog', 'search',
                ],
                'text' => 'The Catalogue page searches titles, authors and genres at once - type any part of what you remember. '
                    .'Each book page shows the blurb, the average member rating, and exactly how many copies are on the shelf right '
                    .'now, plus the Reserve button when you need to queue for one. You can also ask me directly, e.g. '
                    .'"is Clean Code available?".',
                'actions' => [['label' => 'Browse the catalogue', 'url' => route('catalog.index'), 'style' => 'primary']],
            ],
            [
                'id' => 'reviews',
                'title' => 'Reviews and ratings',
                'keywords' => [
                    'write a review', 'leave a review', 'rate a book', 'rating', 'review', 'stars', 'feedback on a book',
                ],
                'text' => 'You can rate and review any book you have borrowed from its catalogue page. Reviews help other members '
                    .'choose and feed the average rating shown on each book.',
                'actions' => [['label' => 'Browse the catalogue', 'url' => route('catalog.index')]],
            ],
            [
                'id' => 'notifications',
                'title' => 'Emails the library sends',
                'keywords' => [
                    'email me', 'will i be notified', 'notify me', 'do you email',
                    'notification', 'reminder', 'alert', 'email',
                ],
                'text' => 'We email you about the things with a deadline: a due date coming up, a book that has gone overdue, a new '
                    .'fine, a reserved copy becoming available for pickup, and your membership expiring or its renewal invoice. '
                    .'Everything we email is also visible in your account, so nothing depends on the mail arriving.',
                'bullets' => [
                    ['title' => 'Due soon and overdue', 'meta' => 'before and after the due date'],
                    ['title' => 'New fine raised', 'meta' => 'with the amount and the book'],
                    ['title' => 'Reservation ready', 'meta' => 'collect by the next 8:00 PM'],
                    ['title' => 'Membership expiry', 'meta' => 'plus the renewal invoice when Auto-Renewal is on'],
                ],
            ],
            [
                'id' => 'borrow_limit',
                'title' => 'How many books you can have at once',
                'keywords' => [
                    'how many books can i', 'borrow limit', 'borrowing limit', 'maximum books', 'at a time', 'limit',
                ],
                'text' => 'Your limit comes from your membership plan. '.$this->tierListSentence()
                    .' The limit counts books you currently have out - '
                    .'return one and the slot frees up immediately.',
                'actions' => [
                    ['label' => 'My books', 'url' => route('member.loans.index')],
                    ['label' => 'My plan', 'url' => route('member.membership.index')],
                ],
            ],
            [
                'id' => 'assistant',
                'title' => 'What the AI Librarian can do',
                'keywords' => [
                    'what can you do', 'what can i ask', 'help me', 'who are you', 'are you a bot', 'chatbot', 'assistant',
                ],
                'text' => 'I answer two kinds of question. About YOUR account, straight from the library records: due dates, fines, '
                    .'reservations, membership and payments. And about the library itself: how borrowing, '
                    .'reservations, fines, lost books and payments work, whether a title is on the shelf, and what to read next.',
                'bullets' => [
                    ['title' => 'Your account', 'meta' => '"when are my books due?", "do I have fines?"'],
                    ['title' => 'Library rules', 'meta' => '"how do reservations work?", "how are fines calculated?"'],
                    ['title' => 'The catalogue', 'meta' => '"is Clean Code available?"'],
                    ['title' => 'Reading ideas', 'meta' => '"recommend me a history book"'],
                ],
            ],
        ];
    }

    // ---------------------------------------------------------------
    // Live values pulled into the articles
    // ---------------------------------------------------------------

    /** The plans, described from the real MembershipTier rows rather than hard-coded numbers. */
    private function tierListSentence(): string
    {
        $tiers = $this->tiers();

        if ($tiers->isEmpty()) {
            return '';
        }

        return 'The plans are: '.$tiers->map(fn (MembershipTier $t) => "{$t->name} - {$t->max_books} books at a time, "
            ."{$t->loan_period_days} days per loan, "
            .((float) $t->price > 0 ? number_format((float) $t->price, 0).' Tk/year' : 'free'))
            ->implode('; ').'.';
    }

    private function tierSentence(): string
    {
        $tier = $this->tiers()->first();

        if (! $tier) {
            return '';
        }

        return 'How many books you may hold and how long you may keep them comes from your membership plan '
            ."(the {$tier->name} plan allows {$tier->max_books} at a time for {$tier->loan_period_days} days).";
    }

    /** @return Collection<int, MembershipTier> */
    private function tiers(): Collection
    {
        return MembershipTier::orderBy('max_books')->get();
    }
}

<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;

/**
 * The "AI Librarian Chatbot", in three layers - and every layer below the
 * one above it is a working answer, not an apology:
 *
 * 1. RULE-BASED intents (below) answer precise account questions - due
 *    dates, fines, reservations, membership limits - straight
 *    from that member's OWN rows in the database, so those answers are
 *    always exact and work with no API key configured.
 * 2. The KNOWLEDGE BASE (LibraryKnowledgeBase) answers "how does X work"
 *    from this library's own written rules. Instant, free, never rate
 *    limited, and guaranteed to agree with what the code actually does.
 * 3. Anything still open-ended (book recommendations, "what should I read
 *    to learn X", general reading questions) goes to an OpenRouter model
 *    (see OpenRouterChatService) when an admin has configured one under
 *    Admin -> AI Settings, with the relevant knowledge-base articles
 *    injected as grounding.
 *
 * When layer 3 is unconfigured OR simply fails - free models are shared
 * capacity and get rate limited - we do NOT tell the member the assistant
 * is broken. A recommendation request is answered from our own catalogue
 * (RecommendationService::forRequest) and anything else falls back to the
 * closest knowledge-base article, so the chatbot keeps working with no LLM
 * at all.
 *
 * Intents are checked MOST SPECIFIC FIRST and the first match wins. That
 * ordering matters: the due-date intent has to sit last because its
 * keywords ("due", "when is") also appear inside questions that are really
 * about fines, reservations or membership.
 *
 * Every answer comes back in two forms: `response` (plain text - the
 * canonical record, and what gets replayed to the LLM as context) and
 * `blocks` (structured cards/rows/buttons the widget renders). See
 * ChatbotPresenter.
 */
class ChatbotIntentResolver
{
    public function __construct(
        private readonly OpenRouterChatService $llm,
        private readonly ChatbotPresenter $presenter,
        private readonly LibraryKnowledgeBase $knowledgeBase,
        private readonly RecommendationService $recommendations,
    ) {}

    /**
     * @param  array<int, array{message: string, response: string}>  $history  recent exchanges, oldest first
     * @return array{intent: string, response: string, blocks: array<int, array>}
     */
    public function resolve(User $user, string $message, array $history = []): array
    {
        $text = strtolower(trim($message));

        // Greetings are handled first but ONLY for short messages - "hi,
        // recommend me some physics books" should reach the recommendation
        // logic (LLM), not get a canned hello back.
        if (preg_match('/\b(hello|hi|hey|salam|assalamu)\b/', $text) && str_word_count($text) <= 4) {
            return $this->answer('greeting', $this->greeting());
        }

        foreach ($this->intentHandlers() as $intent => [$patterns, $handler]) {
            foreach ($patterns as $pattern) {
                // Word-boundary match, not substring: 'hi' must not match
                // "history", 'due' must not match "endued", etc.
                if (preg_match('/\b'.preg_quote($pattern, '/').'\b/', $text)) {
                    return $this->answer($intent, $handler($user, $text));
                }
            }
        }

        // "Suggest me something to read" is the one open question we can
        // always answer ourselves, so it never depends on the LLM being up
        // - and it always comes back as book cards, whatever shape the
        // model's prose arrived in.
        if ($this->looksLikeRecommendation($text)) {
            $answer = $this->askLlm($user, $message, $history);

            return $answer
                ? $this->withBookCards($answer, $user, $message)
                : $this->answer('recommendation', $this->localRecommendations($user, $message));
        }

        // A confident knowledge-base hit beats an LLM answer: it is this
        // library's real policy rather than a plausible-sounding guess, and
        // it costs nothing and cannot be rate limited.
        if ($article = $this->knowledgeBase->find($message)) {
            return $this->answer('knowledge_base', [
                'text' => $article['text'],
                'blocks' => $this->knowledgeBase->blocksFor($article),
            ]);
        }

        if ($answer = $this->askLlm($user, $message, $history)) {
            return $answer;
        }

        // No LLM (or it failed): answer from the closest article we have,
        // however weak the match, before admitting defeat.
        if ($article = $this->knowledgeBase->find($message, minimumScore: 1)) {
            return $this->answer('knowledge_base', [
                'text' => $article['text'],
                'blocks' => $this->knowledgeBase->blocksFor($article),
            ]);
        }

        return $this->answer('unrecognized', $this->fallback());
    }

    /**
     * One LLM attempt, already turned into a chat answer. Null when the AI
     * layer is switched off or the call failed, which is always a cue to
     * fall back to something local rather than to surface an error.
     *
     * @param  array<int, array{message: string, response: string}>  $history
     * @return array{intent: string, response: string, blocks: array<int, array>}|null
     */
    private function askLlm(User $user, string $message, array $history): ?array
    {
        if (! $this->llm->isConfigured()) {
            return null;
        }

        $aiResponse = $this->llm->answer($user, $message, $history);

        if ($aiResponse === null) {
            return null;
        }

        return [
            'intent' => 'ai_generated',
            'response' => $aiResponse,
            // Pulls any recommended titles back out of the prose and
            // re-checks them against our real catalogue.
            'blocks' => $this->presenter->fromText($aiResponse),
        ];
    }

    /**
     * Guarantees that an answer to "suggest me some books" contains book
     * cards, whatever the model wrote.
     *
     * Why this exists: the same question answered fine on a fresh account
     * but came back as a paragraph of prose on an account with chat
     * history. The history is replayed to the model as previous turns, and
     * models copy the FORMAT of earlier replies over any instruction in the
     * system prompt - so the member with a real conversation behind them
     * got the worst formatting. Rather than fight that with prompt wording,
     * the cards are now built here:
     *
     * 1. the model followed the format - use its cards;
     * 2. it wrote prose - find our titles inside that prose and card them;
     * 3. it named nothing we stock - add our own catalogue suggestions
     *    under its answer.
     *
     * @param  array{intent: string, response: string, blocks: array<int, array>}  $answer
     * @return array{intent: string, response: string, blocks: array<int, array>}
     */
    private function withBookCards(array $answer, User $user, string $message): array
    {
        foreach ($answer['blocks'] as $block) {
            if (($block['type'] ?? '') === 'books') {
                return $answer;
            }
        }

        $mentioned = $this->presenter->mentionedBooks($answer['response']);

        if ($mentioned !== []) {
            $answer['blocks'][] = ChatbotPresenter::books($mentioned, 'On our shelves right now:');

            return $answer;
        }

        $local = $this->localRecommendations($user, $message);

        // Keep the model's own words, then show what we can actually lend.
        $answer['blocks'] = array_merge($answer['blocks'], $local['blocks']);
        $answer['response'] = $answer['response']."\n\n".$local['text'];

        return $answer;
    }

    /** Book-suggestion requests, which we can serve from the catalogue with no LLM. */
    private function looksLikeRecommendation(string $text): bool
    {
        return (bool) preg_match(
            '/\b(recommend|recommendation|recommendations|suggest|suggestion|suggestions|'
            .'what (should|can) i read|what to read|something to read|reading list|worth reading|'
            .'books? (about|on|for)|any (good|nice) books?)\b/',
            $text
        );
    }

    /**
     * Recommendations built from our own shelves - the answer a library
     * should be able to give without asking anyone else.
     *
     * @return array{text: string, blocks: array<int, array>}
     */
    private function localRecommendations(User $user, string $message): array
    {
        $books = $this->recommendations->forRequest($user, $message);

        if ($books->isEmpty()) {
            return [
                'text' => 'I don\'t have anything to suggest from the catalogue yet - browse the Catalogue page to see what we stock.',
                'blocks' => [
                    ChatbotPresenter::text("I don't have anything to suggest from the catalogue yet."),
                    ChatbotPresenter::actions([['label' => 'Browse the catalogue', 'url' => route('catalog.index')]]),
                ],
            ];
        }

        $intro = 'Here are some from our shelves you might enjoy:';

        $lines = $books->map(fn (Book $b) => "- \"{$b->title}\" by {$b->author}"
            .($b->genre ? " ({$b->genre})" : '')
            .' - '.$b->availableCopiesCount().' of '.$b->copies->count().' copies available');

        $cards = $books->map(fn (Book $b) => $this->presenter->bookCard(
            $b->title,
            $b->author,
            $b->genre ? "From our {$b->genre} shelf" : '',
        ))->all();

        return [
            'text' => $intro."\n".$lines->implode("\n"),
            'blocks' => [
                ChatbotPresenter::text($intro),
                ChatbotPresenter::books($cards),
                ChatbotPresenter::actions([['label' => 'Browse the catalogue', 'url' => route('catalog.index')]]),
            ],
        ];
    }

    /**
     * Normalises a handler's return value. Handlers may return either a
     * plain string (simple answers) or a ['text' => ..., 'blocks' => ...]
     * pair when they have something richer to show.
     *
     * @return array{intent: string, response: string, blocks: array<int, array>}
     */
    private function answer(string $intent, string|array $result): array
    {
        if (is_string($result)) {
            return ['intent' => $intent, 'response' => $result, 'blocks' => [ChatbotPresenter::text($result)]];
        }

        return [
            'intent' => $intent,
            'response' => $result['text'],
            'blocks' => $result['blocks'] ?? [ChatbotPresenter::text($result['text'])],
        ];
    }

    /**
     * @return array<string, array{0: string[], 1: \Closure}>
     */
    private function intentHandlers(): array
    {
        return [
            // --- Specific "how do I..." questions, before anything that
            // just keyword-matches on the same nouns. ---
            'reserve_howto' => [
                ['how do i reserve', 'how to reserve', 'how can i reserve'],
                fn () => $this->reserveHowto(),
            ],
            'lost_book_howto' => [
                ['lost my book', 'lost a book', 'report lost', 'lost book'],
                fn (User $u) => $this->lostBookHowto($u),
            ],
            'payment_howto' => [
                ['how do i pay', 'how to pay', 'payment method', 'pay online', 'payment history'],
                fn (User $u) => $this->answerPayments($u),
            ],

            // --- Account lookups. ---
            'reservation_status' => [
                ['reservation', 'reservations', 'reserved', 'queue', 'waiting list'],
                fn (User $u) => $this->answerReservations($u),
            ],
            'membership_rules' => [
                ['membership', 'my plan', 'auto-renewal', 'auto renewal', 'how many books', 'borrow limit', 'borrowing limit'],
                fn (User $u) => $this->answerMembership($u),
            ],
            'fine_lookup' => [
                ['fine', 'fines', 'owe', 'penalty', 'late fee'],
                fn (User $u) => $this->answerFines($u),
            ],
            'availability_lookup' => [
                // Deliberately narrow ('do you have' was removed): "do you
                // have any recommendations?" should go to the LLM, which
                // also knows the catalog and can answer availability-ish
                // questions conversationally.
                ['available', 'availability', 'copies of', 'in stock'],
                fn (User $u, string $text) => $this->answerAvailability($text),
            ],

            // --- Broadest keywords LAST. 'due' and 'when is' appear in
            // plenty of questions that are really about something else
            // ("when is my reservation ready?", "when is my fine due?"),
            // so this intent only gets what nothing above claimed. ---
            'due_date_lookup' => [
                ['due date', 'due dates', 'due back', 'when is', 'when are', 'due'],
                fn (User $u) => $this->answerDueDates($u),
            ],
        ];
    }

    private function greeting(): array
    {
        return [
            'text' => "Hello! I'm your AI Librarian. Ask me about your due dates, fines, reservations, membership limits - or for book recommendations and learning advice.",
            'blocks' => [
                ChatbotPresenter::text("Hello! I'm your AI Librarian. Here's what I can help with:"),
                ChatbotPresenter::list([
                    ['title' => 'Your account', 'meta' => 'due dates, fines, reservations, membership'],
                    ['title' => 'The catalogue', 'meta' => 'what we stock and what is on the shelf right now'],
                    ['title' => 'Recommendations', 'meta' => 'what to read next, or what to read to learn a topic'],
                ]),
            ],
        ];
    }

    private function answerDueDates(User $user): array
    {
        $loans = $user->loans()->where('status', 'active')->with('bookCopy.book')->get();

        if ($loans->isEmpty()) {
            return [
                'text' => "You don't have any books currently borrowed.",
                'blocks' => [
                    ChatbotPresenter::text("You don't have any books currently borrowed."),
                    ChatbotPresenter::actions([['label' => 'Browse the catalogue', 'url' => route('catalog.index')]]),
                ],
            ];
        }

        $lines = $loans->map(fn ($loan) => "- \"{$loan->bookCopy->book->title}\" is due on {$loan->due_at->format('d M Y')}".($loan->isOverdue() ? ' (OVERDUE)' : ''));

        $rows = $loans->map(function ($loan) {
            $overdue = $loan->isOverdue();

            return [
                'title' => $loan->bookCopy->book->title,
                'meta' => 'Due '.$loan->due_at->format('d M Y'),
                'badge' => $overdue ? 'Overdue' : $loan->due_at->diffForHumans(),
                'tone' => $overdue ? 'danger' : 'success',
            ];
        })->all();

        return [
            'text' => "Here's what you currently have out:\n".$lines->implode("\n"),
            'blocks' => [
                ChatbotPresenter::text("Here's what you currently have out:"),
                ChatbotPresenter::list($rows),
                ChatbotPresenter::actions([['label' => 'View my books', 'url' => route('member.loans.index')]]),
            ],
        ];
    }

    /** Returns a plain string for the simple "nothing owed" case, blocks otherwise - see answer(). */
    private function answerFines(User $user): string|array
    {
        $unpaid = $user->fines()->where('status', 'unpaid')->with('loan.bookCopy.book')->get();

        if ($unpaid->isEmpty()) {
            return 'You have no unpaid fines. Great job returning books on time!';
        }

        $total = (float) $unpaid->sum('amount');

        $text = "You have {$unpaid->count()} unpaid fine(s) totalling ".number_format($total, 2).' Tk. '
            .'Fines are 5 Tk/day for days 1-3 late, 10 Tk/day for days 4-10, and 20 Tk/day from day 11 onward. '
            .'You can pay them online from the "My Fines" page.';

        $rows = $unpaid->map(fn ($fine) => [
            'title' => $fine->loan?->bookCopy?->book?->title ?? 'Late return',
            'meta' => $fine->days_late.' day(s) late',
            'badge' => number_format((float) $fine->amount, 2).' Tk',
            'tone' => 'danger',
        ])->all();

        return [
            'text' => $text,
            'blocks' => [
                ChatbotPresenter::stat('Unpaid fines', number_format($total, 2).' Tk', 'danger', $unpaid->count().' fine(s) outstanding'),
                ChatbotPresenter::list($rows),
                ChatbotPresenter::text('Rates are 5 Tk/day for days 1-3 late, 10 Tk/day for days 4-10, and 20 Tk/day from day 11 onward.'),
                ChatbotPresenter::actions([['label' => 'Pay online now', 'url' => route('member.fines.index'), 'style' => 'danger']]),
            ],
        ];
    }

    private function answerPayments(User $user): array
    {
        $pending = $user->payments()->where('status', 'pending')->count();

        $text = 'All payments are made online through our payment gateway - membership plans from the "Membership" page, '
            .'fines from "My Fines", and lost-book charges from "Lost Books". Your full payment history and receipts are under "Payments".'
            .($pending > 0 ? " You currently have {$pending} payment(s) started but not completed." : '');

        return [
            'text' => $text,
            'blocks' => array_values(array_filter([
                ChatbotPresenter::text('Everything is paid online through our secure gateway - nothing is settled at the desk:'),
                ChatbotPresenter::list([
                    ['title' => 'Membership plans', 'meta' => 'buy or renew from the Membership page'],
                    ['title' => 'Fines', 'meta' => 'pay from My Fines'],
                    ['title' => 'Lost-book charges', 'meta' => 'pay from Lost Books'],
                ]),
                $pending > 0
                    ? ChatbotPresenter::text("You have {$pending} payment(s) started but not completed.")
                    : null,
                ChatbotPresenter::actions([
                    ['label' => 'My payments', 'url' => route('payments.index')],
                    ['label' => 'My fines', 'url' => route('member.fines.index')],
                ]),
            ])),
        ];
    }

    private function answerReservations(User $user): array
    {
        $reservations = $user->reservations()
            ->whereIn('status', Reservation::ACTIVE_STATUSES)
            ->with('book')
            ->get();

        if ($reservations->isEmpty()) {
            return [
                'text' => "You don't have any active reservations right now. You can reserve any book from its catalog page - a librarian will approve your request.",
                'blocks' => [
                    ChatbotPresenter::text("You don't have any active reservations right now. You can reserve any book from its catalogue page - a librarian will approve your request."),
                    ChatbotPresenter::actions([['label' => 'Browse the catalogue', 'url' => route('catalog.index')]]),
                ],
            ];
        }

        $lines = $reservations->map(function ($r) {
            if ($r->status === 'ready') {
                $deadline = $r->pickupDeadlineForRequester()?->format('d M Y H:i');

                return "- \"{$r->book->title}\" is READY for pickup - collect it before {$deadline}.";
            }

            if ($r->status === 'pending') {
                return "- \"{$r->book->title}\": your request is awaiting librarian approval.";
            }

            return "- \"{$r->book->title}\": you're in the waiting queue.";
        });

        $rows = $reservations->map(function ($r) {
            return match ($r->status) {
                'ready' => [
                    'title' => $r->book->title,
                    'meta' => 'Collect before '.$r->pickupDeadlineForRequester()?->format('d M Y H:i'),
                    'badge' => 'Ready',
                    'tone' => 'success',
                ],
                'pending' => [
                    'title' => $r->book->title,
                    'meta' => 'Awaiting librarian approval',
                    'badge' => 'Pending',
                    'tone' => 'warning',
                ],
                default => [
                    'title' => $r->book->title,
                    'meta' => 'Waiting in the queue',
                    'badge' => 'Waiting',
                    'tone' => 'secondary',
                ],
            };
        })->all();

        return [
            'text' => "Here's your reservation status:\n".$lines->implode("\n"),
            'blocks' => [
                ChatbotPresenter::text("Here's your reservation status:"),
                ChatbotPresenter::list($rows),
                ChatbotPresenter::actions([['label' => 'My reservations', 'url' => route('member.reservations.index')]]),
            ],
        ];
    }

    private function answerMembership(User $user): array
    {
        if (! $user->hasActiveMembership()) {
            return [
                'text' => "You don't currently have an active membership, so you can't borrow books yet. "
                    .'Go to the "Membership" page to choose a plan - free plans start instantly, and paid plans start as soon as your online payment goes through.',
                'blocks' => [
                    ChatbotPresenter::text("You don't currently have an active membership, so you can't borrow books yet. Free plans start instantly; paid plans start as soon as your online payment goes through."),
                    ChatbotPresenter::actions([['label' => 'Choose a plan', 'url' => route('member.membership.index'), 'style' => 'primary']]),
                ],
            ];
        }

        $membership = $user->activeMembership;
        $tier = $membership->tier;
        $current = $user->loans()->where('status', 'active')->count();

        $text = "You're on the {$tier->name} plan: up to {$tier->max_books} books at a time, {$tier->loan_period_days} days per loan. "
            ."You currently have {$current}/{$user->currentBorrowLimit()} books borrowed. ";
        if ($membership->expires_at === null) {
            $text .= 'Basic stays active automatically and has no expiry or renewal date.';
        } else {
            $text .= "Your plan renews on {$membership->expires_at->format('d M Y')} and Auto-Renewal is "
                .($membership->auto_renew ? 'ON' : 'OFF - nothing will be charged automatically').'.';
        }

        $details = [
            ['title' => 'Borrow limit', 'meta' => $tier->max_books.' books at a time'],
            ['title' => 'Loan period', 'meta' => $tier->loan_period_days.' days per book'],
        ];
        if ($membership->expires_at === null) {
            $details[] = ['title' => 'Renewal', 'meta' => 'Basic stays active automatically'];
        } else {
            $details[] = ['title' => 'Renews on', 'meta' => $membership->expires_at->format('d M Y')];
            $details[] = [
                'title' => 'Auto-Renewal',
                'meta' => $membership->auto_renew
                    ? "We'll email a payment link on the renewal date"
                    : 'Nothing will be charged automatically',
                'badge' => $membership->auto_renew ? 'ON' : 'OFF',
                'tone' => $membership->auto_renew ? 'success' : 'secondary',
            ];
        }

        return [
            'text' => $text,
            'blocks' => [
                ChatbotPresenter::stat('Your plan', $tier->name, 'primary', "{$current} of {$user->currentBorrowLimit()} books borrowed"),
                ChatbotPresenter::list($details),
                ChatbotPresenter::actions([['label' => 'Manage membership', 'url' => route('member.membership.index')]]),
            ],
        ];
    }

    /** The policy itself lives in the knowledge base so this can't drift from it. */
    private function reserveHowto(): array
    {
        $article = $this->knowledgeBase->article('reservations');

        return ['text' => $article['text'], 'blocks' => $this->knowledgeBase->blocksFor($article)];
    }

    /** Knowledge-base policy, plus what THIS member currently owes on lost books. */
    private function lostBookHowto(User $user): array
    {
        $article = $this->knowledgeBase->article('lost_books');
        $outstanding = (float) $user->lostBooks()->where('status', 'awaiting_payment')->sum('total_payable');

        $text = 'Sorry to hear that. '.$article['text'];

        $blocks = $this->knowledgeBase->blocksFor($article);
        $blocks[0] = ChatbotPresenter::text($text);

        if ($outstanding > 0) {
            // Insert the balance ahead of the buttons that pay it.
            array_splice($blocks, -1, 0, [
                ChatbotPresenter::stat('You owe', number_format($outstanding, 2).' Tk', 'danger', 'lost-book charges awaiting payment'),
            ]);
        }

        return ['text' => $text, 'blocks' => $blocks];
    }

    /** Returns a plain string when there's nothing to render as a card - see answer(). */
    private function answerAvailability(string $text): string|array
    {
        // Strip the lead-in phrases so whatever's left is (hopefully) the
        // book title/keyword. These are whole-phrase, anchored patterns on
        // purpose: a plain str_ireplace of words like "is" also ate the
        // middle of real titles ("History" -> "Htory").
        $query = preg_replace(
            [
                '/^(hi|hey|hello)\b[,\s]*/i',
                '/\b(do you have|have you got|can i (get|borrow|find)|is there|are there)\b/i',
                '/\b(any )?(copies|copy) of\b/i',
                '/\b(is|are|the book)\b\s+/i',
                '/\b(available|availability|in stock|right now|at the moment)\b/i',
                '/[?.!]+/',
            ],
            ' ',
            $text
        );

        $query = trim(preg_replace('/\s+/', ' ', $query));

        if ($query === '') {
            return 'Which book would you like me to check? Try "is [title] available".';
        }

        $matches = Book::search($query)->with('copies')->take(3)->get();

        if ($matches->isEmpty()) {
            return [
                'text' => "I couldn't find a title matching \"{$query}\" in the catalog. Try browsing the Catalog page instead.",
                'blocks' => [
                    ChatbotPresenter::text("I couldn't find a title matching \"{$query}\" in the catalogue."),
                    ChatbotPresenter::actions([['label' => 'Browse the catalogue', 'url' => route('catalog.index')]]),
                ],
            ];
        }

        $lines = $matches->map(fn (Book $b) => "- \"{$b->title}\" by {$b->author}: {$b->availableCopiesCount()} of {$b->copies->count()} copies available");

        $cards = $matches->map(fn (Book $b) => $this->presenter->bookCard($b->title, $b->author))->all();

        return [
            'text' => "Here's what I found:\n".$lines->implode("\n"),
            'blocks' => [
                ChatbotPresenter::text("Here's what I found:"),
                ChatbotPresenter::books($cards),
            ],
        ];
    }

    /**
     * Last resort: nothing matched an intent, the knowledge base has no
     * article for it, and the LLM was off or unreachable. Say what CAN be
     * answered instead of apologising for a service the member never asked
     * about.
     */
    private function fallback(): array
    {
        $text = "I'm not sure how to help with that one. I can answer questions about your due dates, fines, reservations, "
            .'membership and payments, about how borrowing, reservations, fines, lost books and payments work here, '
            .'whether a title is on the shelf, and what to read next.';

        return [
            'text' => $text,
            'blocks' => [
                ChatbotPresenter::text("I'm not sure how to help with that one. Try one of these:"),
                ChatbotPresenter::list([
                    ['title' => 'When are my books due?'],
                    ['title' => 'How are late fines calculated?'],
                    ['title' => 'How do reservations work?'],
                    ['title' => 'Recommend me a history book'],
                    ['title' => 'Is [book title] available?'],
                ]),
            ],
        ];
    }
}

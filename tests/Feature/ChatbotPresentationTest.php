<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Setting;
use App\Models\User;
use App\Services\ChatbotIntentResolver;
use App\Services\ChatbotPresenter;
use App\Services\OpenRouterChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Covers the structured "blocks" the chat widget renders.
 *
 * The interesting part is that a book the LLM merely *names* is re-matched
 * against our own catalogue, so the card shows real live availability and
 * links to the real page - rather than trusting whatever the model claimed.
 */
class ChatbotPresentationTest extends TestCase
{
    use RefreshDatabase;

    private function configureAi(): void
    {
        Setting::set('ai_enabled', '1');
        Setting::set('openrouter_api_key', Crypt::encryptString('sk-or-v1-test-key'));
        Setting::set('openrouter_model', OpenRouterChatService::DEFAULT_MODEL);
    }

    private function fakeAiReply(string $content): void
    {
        Http::fake([
            'openrouter.ai/api/v1/chat/*' => Http::response([
                'choices' => [['message' => ['content' => $content]]],
            ]),
        ]);
    }

    private function stockedBook(string $title, string $author, int $copies = 2, int $available = 1): Book
    {
        $book = Book::factory()->create(['title' => $title, 'author' => $author, 'genre' => 'Science']);

        for ($i = 0; $i < $copies; $i++) {
            BookCopy::factory()->create([
                'book_id' => $book->id,
                'status' => $i < $available ? 'available' : 'on_loan',
            ]);
        }

        return $book;
    }

    // ---------------------------------------------------------------
    // LLM answers become book cards
    // ---------------------------------------------------------------

    public function test_recommended_titles_become_cards_with_live_availability(): void
    {
        $this->configureAi();
        $this->stockedBook('A Brief History of Time', 'Stephen Hawking', copies: 3, available: 2);

        $this->fakeAiReply(<<<'TEXT'
        Here are two good picks:
        - A Brief History of Time | Stephen Hawking | accessible cosmology
        - Some Book We Do Not Own | Someone Else | a classic on the topic
        TEXT);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a science book');

        $this->assertSame('ai_generated', $result['intent']);

        $books = collect($result['blocks'])->firstWhere('type', 'books');
        $this->assertNotNull($books, 'the recommendation should render as book cards');
        $this->assertCount(2, $books['items']);

        [$stocked, $notStocked] = $books['items'];

        $this->assertTrue($stocked['in_catalogue']);
        $this->assertSame('A Brief History of Time', $stocked['title']);
        $this->assertSame('accessible cosmology', $stocked['reason']);
        $this->assertSame(2, $stocked['available']);
        $this->assertSame(3, $stocked['copies']);
        $this->assertNotNull($stocked['url']);

        // A title we don't stock is still shown - just flagged, with no link.
        $this->assertFalse($notStocked['in_catalogue']);
        $this->assertNull($notStocked['url']);
    }

    /** Models drift off the requested format, so the looser prose shape must parse too. */
    public function test_the_looser_title_by_author_format_also_becomes_cards(): void
    {
        $this->configureAi();
        $this->stockedBook('The Selfish Gene', 'Richard Dawkins');

        $this->fakeAiReply(<<<'TEXT'
        Try these:
        - The Selfish Gene by Richard Dawkins - a landmark on evolution
        - Sapiens by Yuval Noah Harari - big-picture human history
        TEXT);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a science book');

        $books = collect($result['blocks'])->firstWhere('type', 'books');

        $this->assertCount(2, $books['items']);
        $this->assertSame('The Selfish Gene', $books['items'][0]['title']);
        $this->assertSame('a landmark on evolution', $books['items'][0]['reason']);
        $this->assertTrue($books['items'][0]['in_catalogue']);
    }

    /** A subtitle the model adds or drops must not lose the catalogue match. */
    public function test_a_title_is_still_matched_when_the_subtitle_differs(): void
    {
        $this->configureAi();
        $this->stockedBook('Sapiens: A Brief History of Humankind', 'Yuval Noah Harari');

        $this->fakeAiReply(<<<'TEXT'
        Two ideas:
        - Sapiens | Yuval Noah Harari | sweeping history of our species
        - Another Title | Nobody | filler
        TEXT);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend history books');

        $books = collect($result['blocks'])->firstWhere('type', 'books');

        $this->assertTrue($books['items'][0]['in_catalogue']);
        // Our spelling of the title wins over the model's shortened one.
        $this->assertSame('Sapiens: A Brief History of Humankind', $books['items'][0]['title']);
    }

    public function test_ordinary_prose_stays_a_plain_text_block(): void
    {
        $this->configureAi();
        $this->fakeAiReply('The library is open from 9am to 8pm on weekdays.');

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'what are the opening hours');

        $this->assertSame([['type' => 'text', 'text' => 'The library is open from 9am to 8pm on weekdays.']], $result['blocks']);
    }

    /** One stray bullet is a sentence, not a recommendation list. */
    public function test_a_single_bullet_is_not_promoted_to_a_card(): void
    {
        $presenter = app(ChatbotPresenter::class);

        $blocks = $presenter->fromText("Something to consider:\n- Dune by Frank Herbert - a classic");

        $this->assertSame(['text'], array_column($blocks, 'type'));
        $this->assertStringContainsString('Dune by Frank Herbert', $blocks[0]['text']);
    }

    // ---------------------------------------------------------------
    // Any model's formatting has to come out looking the same
    // ---------------------------------------------------------------

    /**
     * Regression: swapping the model in Admin -> AI Settings changed how
     * answers LOOKED, because a model that replies with a markdown table
     * instead of the requested pipe lines fell through to a wall of text.
     */
    public function test_a_markdown_table_of_recommendations_still_becomes_cards(): void
    {
        $this->configureAi();
        $this->stockedBook('Dune', 'Frank Herbert');

        $this->fakeAiReply(<<<'TEXT'
        Two to try:
        | Title | Author | Why |
        |-------|--------|-----|
        | Dune | Frank Herbert | the benchmark for world-building |
        | Neuromancer | William Gibson | the book that named cyberspace |
        TEXT);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a sci-fi book');

        $books = collect($result['blocks'])->firstWhere('type', 'books');

        $this->assertNotNull($books, 'a markdown table of books should still render as cards');
        $this->assertCount(2, $books['items']);
        $this->assertSame('Dune', $books['items'][0]['title']);
        $this->assertSame('the benchmark for world-building', $books['items'][0]['reason']);
        $this->assertTrue($books['items'][0]['in_catalogue']);
    }

    /**
     * Regression: on an account with chat history the model answers in
     * prose (it copies the replayed turns), and the member saw a paragraph
     * where a fresh account saw cards. Titles are now recovered from prose.
     */
    public function test_books_named_in_prose_are_still_shown_as_cards(): void
    {
        $this->configureAi();
        $this->stockedBook('Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', copies: 2, available: 2);
        $this->stockedBook('Clean Code', 'Robert C. Martin');

        $this->fakeAiReply('You might enjoy Sapiens for the big picture, and Clean Code if you want something practical.');

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'suggest me a couple of books');

        $books = collect($result['blocks'])->firstWhere('type', 'books');

        $this->assertNotNull($books, 'titles named in prose should still become cards');
        $this->assertSame(
            ['Sapiens: A Brief History of Humankind', 'Clean Code'],
            array_column($books['items'], 'title')
        );
        $this->assertSame(2, $books['items'][0]['available']);
    }

    /** If the model names nothing we stock, we add our own shelves under its answer. */
    public function test_a_recommendation_that_names_nothing_we_stock_gets_catalogue_cards_appended(): void
    {
        $this->configureAi();
        $this->stockedBook('Cosmos', 'Carl Sagan');
        $this->stockedBook('Fundamentals of Physics', 'David Halliday');

        $this->fakeAiReply('Honestly, anything by an author you already like is a good start.');

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'suggest me some science books');

        $types = array_column($result['blocks'], 'type');

        $this->assertSame('text', $types[0]);
        $this->assertContains('books', $types);
        $this->assertStringContainsString('Honestly, anything by an author', $result['response']);
    }

    /** Steps and other non-book lists render as rows, not as a paragraph of bullets. */
    public function test_a_numbered_list_of_steps_becomes_list_rows(): void
    {
        $this->configureAi();

        $this->fakeAiReply(<<<'TEXT'
        Here is how study sessions work best:
        1. Pick one topic - not three at once
        2. Read for 25 minutes - then stop
        3. Write down what you remember - before checking
        TEXT);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'how should I study for exams');

        $list = collect($result['blocks'])->firstWhere('type', 'list');

        $this->assertNotNull($list, 'numbered steps should render as rows');
        $this->assertCount(3, $list['items']);
        $this->assertSame('Here is how study sessions work best:', $list['heading']);
        $this->assertSame('Pick one topic', $list['items'][0]['title']);
        $this->assertSame('not three at once', $list['items'][0]['meta']);
    }

    /** Markdown leaks through from most models; none of it should reach the member. */
    public function test_markdown_noise_is_stripped_from_the_answer(): void
    {
        $this->configureAi();

        $this->fakeAiReply('The **fine** is `5 Tk` per day - see [My Fines](https://example.test/fines).');

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'tell me about studying late at night');

        $this->assertSame('The fine is 5 Tk per day - see My Fines.', $result['response']);
    }

    /** An instruction is not a book, however much "X by Y" it looks like. */
    public function test_advice_bullets_are_not_mistaken_for_book_cards(): void
    {
        $presenter = app(ChatbotPresenter::class);

        $blocks = $presenter->fromText("- Return books by the due date - it protects your score\n- Pay fines online - the desk cannot take cash");

        $this->assertSame(['list'], array_column($blocks, 'type'));
    }

    // ---------------------------------------------------------------
    // Rule-based intents build their own blocks from live data
    // ---------------------------------------------------------------

    public function test_the_fines_answer_renders_a_balance_rows_and_a_pay_button(): void
    {
        $member = User::factory()->create();
        $fine = $this->makeFine($member, 45);

        $result = app(ChatbotIntentResolver::class)->resolve($member, 'do I have any fines?');

        $types = array_column($result['blocks'], 'type');
        $this->assertContains('stat', $types);
        $this->assertContains('list', $types);
        $this->assertContains('actions', $types);

        $stat = collect($result['blocks'])->firstWhere('type', 'stat');
        $this->assertSame('45.00 Tk', $stat['value']);

        $actions = collect($result['blocks'])->firstWhere('type', 'actions');
        $this->assertSame(route('member.fines.index'), $actions['items'][0]['url']);

        // The plain-text version is still recorded for the LLM's context.
        $this->assertStringContainsString('45.00 Tk', $result['response']);
        $this->assertSame($fine->id, $member->fines()->first()->id);
    }

    public function test_an_availability_question_renders_book_cards(): void
    {
        $member = User::factory()->create();
        $this->stockedBook('Clean Code', 'Robert C. Martin', copies: 4, available: 0);

        $result = app(ChatbotIntentResolver::class)->resolve($member, 'is Clean Code available?');

        $this->assertSame('availability_lookup', $result['intent']);

        $books = collect($result['blocks'])->firstWhere('type', 'books');
        $this->assertSame('Clean Code', $books['items'][0]['title']);
        $this->assertSame(0, $books['items'][0]['available']);
        $this->assertSame(4, $books['items'][0]['copies']);
    }

    public function test_blocks_are_stored_and_replayed_by_the_history_endpoint(): void
    {
        $member = User::factory()->create();
        $this->makeFine($member, 30);

        $this->actingAs($member)->postJson('/chatbot/ask', ['message' => 'do I have any fines?'])
            ->assertOk()
            ->assertJsonPath('blocks.0.type', 'stat');

        $this->actingAs($member)->getJson('/chatbot/history')
            ->assertOk()
            ->assertJsonPath('0.blocks.0.type', 'stat');
    }

    private function makeFine(User $member, float $amount): \App\Models\Fine
    {
        $copy = BookCopy::factory()->create(['book_id' => Book::factory()->create()->id, 'status' => 'on_loan']);

        $loan = \App\Models\Loan::create([
            'user_id' => $member->id,
            'book_copy_id' => $copy->id,
            'issued_by' => User::factory()->admin()->create()->id,
            'issued_at' => now()->subDays(20),
            'due_at' => now()->subDays(5),
            'status' => 'active',
        ]);

        return \App\Models\Fine::create([
            'loan_id' => $loan->id,
            'user_id' => $member->id,
            'days_late' => 5,
            'amount' => $amount,
            'status' => 'unpaid',
        ]);
    }
}

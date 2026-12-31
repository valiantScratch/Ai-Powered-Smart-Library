<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Setting;
use App\Models\User;
use App\Services\ChatbotIntentResolver;
use App\Services\LibraryKnowledgeBase;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The chatbot's own knowledge base: the library's rules, answered locally.
 *
 * The point of all of this is that the assistant does not depend on an
 * external model to be useful. Policy questions are answered from
 * LibraryKnowledgeBase and recommendations from our own catalogue, so a
 * rate-limited free model - the normal state of shared free capacity -
 * changes nothing a member can see.
 */
class ChatbotKnowledgeBaseTest extends TestCase
{
    use RefreshDatabase;

    private function configureAi(): void
    {
        Setting::set('ai_enabled', '1');
        Setting::set('openrouter_api_key', Crypt::encryptString('sk-or-v1-test-key'));
    }

    private function stockedBook(string $title, string $genre = 'Science', string $author = 'Someone'): Book
    {
        $book = Book::factory()->create(['title' => $title, 'author' => $author, 'genre' => $genre]);
        BookCopy::factory()->create(['book_id' => $book->id, 'status' => 'available']);

        return $book;
    }

    // ---------------------------------------------------------------
    // Policy questions never need the LLM
    // ---------------------------------------------------------------

    public function test_a_policy_question_is_answered_from_the_knowledge_base_without_any_llm(): void
    {
        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'how do I return a book and can I extend my loan?');

        $this->assertSame('knowledge_base', $result['intent']);
        $this->assertStringContainsString('library desk', $result['response']);
    }

    /** A rule we know beats a model that might guess - and it costs nothing. */
    public function test_the_knowledge_base_is_preferred_over_the_llm(): void
    {
        $this->configureAi();
        Http::fake(); // any OpenRouter call would fail the assertion below

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'what emails will the library send me?');

        $this->assertSame('knowledge_base', $result['intent']);
        Http::assertNothingSent();
    }

    /** Vague questions must still reach the LLM rather than being force-fitted to an article. */
    public function test_an_unrelated_question_is_not_hijacked_by_the_knowledge_base(): void
    {
        $this->configureAi();

        Http::fake([
            'openrouter.ai/api/v1/chat/*' => Http::response([
                'choices' => [['message' => ['content' => 'Try reading in short focused blocks.']]],
            ]),
        ]);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'any advice on concentrating while studying at night?');

        $this->assertSame('ai_generated', $result['intent']);
    }

    /** The knowledge base is also what the LLM is told to answer policy from. */
    public function test_the_llm_prompt_is_grounded_in_the_knowledge_base(): void
    {
        $this->configureAi();

        Http::fake([
            'openrouter.ai/api/v1/chat/*' => Http::response([
                'choices' => [['message' => ['content' => 'Sure.']]],
            ]),
        ]);

        app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'any advice on concentrating while studying at night?');

        Http::assertSent(function ($request) {
            $prompt = $request->data()['messages'][0]['content'];

            return str_contains($prompt, '5 Tk/day for days 1-3 late')
                && str_contains($prompt, 'Never invent a rule');
        });
    }

    public function test_every_article_renders_as_blocks(): void
    {
        $kb = app(LibraryKnowledgeBase::class);

        foreach ($kb->topics() as $title) {
            $this->assertIsString($title);
        }

        $article = $kb->article('fines');
        $blocks = $kb->blocksFor($article);

        $this->assertSame('text', $blocks[0]['type']);
        $this->assertContains('list', array_column($blocks, 'type'));
        $this->assertContains('actions', array_column($blocks, 'type'));
    }

    // ---------------------------------------------------------------
    // Recommendations from our own shelves
    // ---------------------------------------------------------------

    public function test_a_topic_request_matches_books_on_that_subject(): void
    {
        $this->stockedBook('Cosmos', genre: 'Astronomy');
        $this->stockedBook('The Pragmatic Programmer', genre: 'Programming');
        $this->stockedBook('Clean Code', genre: 'Programming');

        $books = app(RecommendationService::class)
            ->forRequest(User::factory()->create(), 'can you suggest some good programming books?');

        $this->assertEqualsCanonicalizing(
            ['The Pragmatic Programmer', 'Clean Code'],
            $books->pluck('title')->all()
        );
    }

    /** With no usable topic, fall back to the personalised/popular engine rather than nothing. */
    public function test_a_bare_request_falls_back_to_general_recommendations(): void
    {
        $this->stockedBook('Cosmos', genre: 'Astronomy');

        $books = app(RecommendationService::class)
            ->forRequest(User::factory()->create(), 'recommend me something to read');

        $this->assertSame(['Cosmos'], $books->pluck('title')->all());
    }

    /** A topic we stock nothing on still gets an answer, not an apology. */
    public function test_an_unstocked_topic_still_returns_suggestions(): void
    {
        $this->stockedBook('Cosmos', genre: 'Astronomy');

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a book about medieval falconry');

        $this->assertSame('recommendation', $result['intent']);
        $this->assertStringContainsString('Cosmos', $result['response']);
    }

    /** The local answer is structured too - cards with live shelf counts, not a text dump. */
    public function test_local_recommendations_render_as_book_cards(): void
    {
        $this->stockedBook('Cosmos', genre: 'Astronomy');
        $this->stockedBook('Astronomy Today', genre: 'Astronomy');

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'suggest me astronomy books');

        $books = collect($result['blocks'])->firstWhere('type', 'books');

        $this->assertNotNull($books);
        $this->assertCount(2, $books['items']);
        $this->assertTrue($books['items'][0]['in_catalogue']);
        $this->assertSame(1, $books['items'][0]['available']);
        $this->assertNotNull($books['items'][0]['url']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\ChatbotIntentResolver;
use App\Services\OpenRouterChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Covers the chatbot's two-layer behaviour: rule-based intents keep
 * answering account questions locally, open-ended questions go to an
 * OpenRouter free model when configured, and everything degrades
 * gracefully when the API is unconfigured or failing. OpenRouter is
 * faked - no real API calls.
 */
class ChatbotAiFallbackTest extends TestCase
{
    use RefreshDatabase;

    private function configureAi(): void
    {
        Setting::set('ai_enabled', '1');
        Setting::set('openrouter_api_key', Crypt::encryptString('sk-or-v1-test-key'));
        Setting::set('openrouter_model', OpenRouterChatService::DEFAULT_MODEL);
    }

    public function test_open_question_is_answered_by_the_llm_when_configured(): void
    {
        $this->configureAi();

        Http::fake([
            'openrouter.ai/api/v1/chat/*' => Http::response([
                'choices' => [['message' => ['content' => 'I recommend "A Brief History of Time" from our catalog.']]],
            ]),
        ]);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a physics book to learn from');

        $this->assertSame('ai_generated', $result['intent']);
        $this->assertStringContainsString('A Brief History of Time', $result['response']);
    }

    public function test_reasoning_think_blocks_are_stripped_from_llm_answers(): void
    {
        $this->configureAi();

        Http::fake([
            'openrouter.ai/api/v1/chat/*' => Http::response([
                'choices' => [['message' => ['content' => "<think>The user wants physics books. Our catalog has Hawking...</think>\nTry \"A Brief History of Time\" by Stephen Hawking - it's in our catalog."]]],
            ]),
        ]);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a physics book');

        $this->assertStringNotContainsString('<think>', $result['response']);
        $this->assertStringStartsWith('Try "A Brief History of Time"', $result['response']);
    }

    public function test_earlier_exchanges_are_sent_to_the_llm_as_conversation_context(): void
    {
        $this->configureAi();

        Http::fake([
            'openrouter.ai/api/v1/chat/*' => Http::response([
                'choices' => [['message' => ['content' => 'Here are two more.']]],
            ]),
        ]);

        app(ChatbotIntentResolver::class)->resolve(
            User::factory()->create(),
            'any more like that?',
            [['message' => 'recommend a physics book', 'response' => 'Try A Brief History of Time.']],
        );

        Http::assertSent(function ($request) {
            $messages = $request->data()['messages'];

            // system + the prior exchange (user/assistant) + a format
            // reminder that has to outrank the replayed turns + the question
            return count($messages) === 5
                && $messages[1]['content'] === 'recommend a physics book'
                && $messages[2]['role'] === 'assistant'
                && $messages[3]['role'] === 'system'
                && str_contains($messages[3]['content'], 'Title | Author')
                && $messages[4]['content'] === 'any more like that?';
        });
    }

    /**
     * Regression: the same question formatted beautifully on a fresh
     * account and as a wall of prose on one with chat history, because the
     * replayed turns taught the model to write that way. Long replayed
     * answers are trimmed so they can't set the style.
     */
    public function test_replayed_history_is_trimmed_so_it_cannot_dictate_the_format(): void
    {
        $this->configureAi();

        Http::fake([
            'openrouter.ai/api/v1/chat/*' => Http::response([
                'choices' => [['message' => ['content' => 'Sure.']]],
            ]),
        ]);

        app(ChatbotIntentResolver::class)->resolve(
            User::factory()->create(),
            'any more like that?',
            [['message' => 'what do I have out?', 'response' => str_repeat('a very long plain text listing. ', 40)]],
        );

        Http::assertSent(fn ($request) => strlen($request->data()['messages'][2]['content']) <= 250);
    }

    public function test_account_questions_stay_rule_based_even_when_llm_is_configured(): void
    {
        $this->configureAi();
        Http::fake(); // any OpenRouter call would fail the assertion below

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'do I have any fines?');

        $this->assertSame('fine_lookup', $result['intent']);
        Http::assertNothingSent();
    }

    /**
     * Regression: "due" and "when is" used to be checked before the more
     * specific intents, so a question about reservations was answered with
     * a list of due dates.
     */
    public function test_broad_due_keywords_do_not_hijack_more_specific_questions(): void
    {
        $member = User::factory()->create();

        $this->assertSame(
            'reservation_status',
            app(ChatbotIntentResolver::class)->resolve($member, 'when is my reserved book ready?')['intent']
        );

        $this->assertSame(
            'membership_rules',
            app(ChatbotIntentResolver::class)->resolve($member, 'when is my membership due for renewal?')['intent']
        );

        // A genuine due-date question still lands on the due-date intent.
        $this->assertSame(
            'due_date_lookup',
            app(ChatbotIntentResolver::class)->resolve($member, 'when is my book due?')['intent']
        );
    }

    /** With no LLM at all, a recommendation is still answered - from our own shelves. */
    public function test_recommendations_are_served_from_the_catalogue_when_the_llm_is_not_configured(): void
    {
        \App\Models\Book::factory()->create(['title' => 'Physics for Beginners', 'genre' => 'Physics']);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a physics book');

        $this->assertSame('recommendation', $result['intent']);
        $this->assertStringContainsString('Physics for Beginners', $result['response']);
    }

    /**
     * Regression: a failing API call used to answer "I couldn't reach my
     * knowledge service" - the one question a library can always answer
     * itself, refused because an unrelated third party was rate limiting us.
     */
    public function test_a_failing_api_call_falls_back_to_catalogue_recommendations(): void
    {
        $this->configureAi();
        \App\Models\Book::factory()->create(['title' => 'Physics for Beginners', 'genre' => 'Physics']);

        Http::fake(['openrouter.ai/*' => Http::response(['error' => ['message' => 'invalid key']], 401)]);

        $result = app(ChatbotIntentResolver::class)
            ->resolve(User::factory()->create(), 'recommend me a physics book');

        $this->assertSame('recommendation', $result['intent']);
        $this->assertStringNotContainsString("couldn't reach", $result['response']);
        $this->assertStringContainsString('Physics for Beginners', $result['response']);
    }

    /** A rejected key is rejected for every model, so we must not walk the whole backup list. */
    public function test_a_rejected_api_key_is_not_retried_against_every_backup_model(): void
    {
        $this->configureAi();

        Http::fake(['openrouter.ai/*' => Http::response(['error' => ['message' => 'invalid key']], 401)]);

        app(OpenRouterChatService::class)->answer(User::factory()->create(), 'recommend me a book');

        Http::assertSentCount(1);
    }

    /** A rate-limited free model is normal; the answer should come from a backup model instead. */
    public function test_a_rate_limited_model_fails_over_to_a_backup_model(): void
    {
        $this->configureAi();

        Http::fake(function ($request) {
            return $request->data()['model'] === OpenRouterChatService::DEFAULT_MODEL
                ? Http::response(['error' => ['message' => 'Rate limit exceeded']], 429)
                : Http::response(['choices' => [['message' => ['content' => 'Answered by the backup model.']]]]);
        });

        $answer = app(OpenRouterChatService::class)->answer(User::factory()->create(), 'what should I read to learn statistics?');

        $this->assertSame('Answered by the backup model.', $answer);
    }

    /** OpenRouter can return HTTP 200 with an error body - that is not an answer. */
    public function test_an_error_payload_returned_with_http_200_is_not_shown_as_an_answer(): void
    {
        $this->configureAi();

        Http::fake([
            'openrouter.ai/*' => Http::response(['error' => ['message' => 'Rate limit exceeded', 'code' => 429]], 200),
        ]);

        $this->assertNull(
            app(OpenRouterChatService::class)->answer(User::factory()->create(), 'what should I read to learn statistics?')
        );
    }

    public function test_chat_history_endpoint_returns_the_users_own_recent_exchanges_in_order(): void
    {
        $member = User::factory()->create();
        $otherMember = User::factory()->create();

        $member->chatbotLogs()->create(['message' => 'first question', 'response' => 'first answer', 'matched_intent' => 'x']);
        $member->chatbotLogs()->create(['message' => 'second question', 'response' => 'second answer', 'matched_intent' => 'x']);
        // Another user's chat and a stale (>24h) entry must NOT appear.
        $otherMember->chatbotLogs()->create(['message' => 'private question', 'response' => 'private answer', 'matched_intent' => 'x']);
        $stale = $member->chatbotLogs()->create(['message' => 'old question', 'response' => 'old answer', 'matched_intent' => 'x']);
        $stale->timestamps = false;
        $stale->forceFill(['created_at' => now()->subDays(3)])->save();

        $response = $this->actingAs($member)->getJson('/chatbot/history');

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.message', 'first question')
            ->assertJsonPath('1.message', 'second question')
            ->assertJsonMissing(['message' => 'private question'])
            ->assertJsonMissing(['message' => 'old question']);
    }

    /**
     * The dropdown must list every free model OpenRouter currently offers,
     * fetched live - a hard-coded list goes stale within weeks and ends up
     * offering models that no longer exist. Paid models stay out of it: the
     * project must cost nothing to run.
     */
    public function test_the_model_list_is_fetched_live_and_lists_every_free_model(): void
    {
        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(['data' => [
                ['id' => 'nvidia/nemotron-3-super-120b-a12b:free', 'name' => 'NVIDIA: Nemotron 3 Super (free)', 'context_length' => 262144],
                ['id' => 'openai/gpt-oss-20b:free', 'name' => 'OpenAI: gpt-oss-20b (free)', 'context_length' => 131072],
                // Paid models must never appear in the dropdown.
                ['id' => 'meta-llama/llama-3.3-70b-instruct', 'name' => 'Meta: Llama 3.3 70B Instruct'],
                // Nor must anything that cannot reply in text.
                ['id' => 'someone/image-only:free', 'name' => 'Image only', 'architecture' => ['output_modalities' => ['image']]],
            ]]),
        ]);

        $models = app(OpenRouterChatService::class)->availableModels();

        $this->assertArrayHasKey('nvidia/nemotron-3-super-120b-a12b:free', $models);
        $this->assertArrayHasKey('openai/gpt-oss-20b:free', $models);
        $this->assertArrayNotHasKey('meta-llama/llama-3.3-70b-instruct', $models);
        $this->assertArrayNotHasKey('someone/image-only:free', $models);
        // Context length is surfaced in the label to help the admin choose.
        $this->assertStringContainsString('262K context', $models['nvidia/nemotron-3-super-120b-a12b:free']);
    }

    /** Classifiers and code models are offered, but not mixed in with the chat models. */
    public function test_specialised_models_are_grouped_away_from_chat_models(): void
    {
        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(['data' => [
                ['id' => 'nvidia/nemotron-3-super-120b-a12b:free', 'name' => 'NVIDIA: Nemotron 3 Super (free)'],
                ['id' => 'nvidia/nemotron-3.5-content-safety:free', 'name' => 'NVIDIA: Nemotron 3.5 Content Safety (free)'],
                ['id' => 'cohere/north-mini-code:free', 'name' => 'Cohere: North Mini Code (free)'],
            ]]),
        ]);

        $groups = app(OpenRouterChatService::class)->groupedModels();

        $this->assertArrayHasKey(
            'nvidia/nemotron-3-super-120b-a12b:free',
            $groups[OpenRouterChatService::GROUP_GENERAL]
        );
        // Order within a group is alphabetical by label, so compare as sets.
        $this->assertEqualsCanonicalizing(
            ['nvidia/nemotron-3.5-content-safety:free', 'cohere/north-mini-code:free'],
            array_keys($groups[OpenRouterChatService::GROUP_SPECIALISED])
        );
    }

    /** Variant suffixes other than ":free" (":nitro", ":thinking", ...) must be savable. */
    public function test_a_model_id_with_any_variant_suffix_can_be_saved(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/ai-settings', [
            'openrouter_model' => 'meta-llama/llama-3.3-70b-instruct:nitro',
            'ai_enabled' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('meta-llama/llama-3.3-70b-instruct:nitro', Setting::get('openrouter_model'));
    }

    /** OpenRouter's catalogue is public, so the dropdown works before a key is saved. */
    public function test_the_model_list_loads_without_an_api_key(): void
    {
        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(['data' => [
                ['id' => 'openai/gpt-oss-20b:free', 'name' => 'OpenAI: gpt-oss-20b (free)'],
            ]]),
        ]);

        $this->assertTrue(app(OpenRouterChatService::class)->hasLiveModelList());

        Http::assertSent(fn ($request) => ! $request->hasHeader('Authorization'));
    }

    public function test_the_built_in_snapshot_is_used_when_openrouter_is_unreachable(): void
    {
        Http::fake(['openrouter.ai/api/v1/models' => Http::response('', 503)]);

        $service = app(OpenRouterChatService::class);

        $this->assertFalse($service->hasLiveModelList());
        $this->assertArrayHasKey(OpenRouterChatService::DEFAULT_MODEL, $service->availableModels());
    }

    public function test_admin_test_connection_reports_success(): void
    {
        Http::fake([
            'openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => 'OK']]]]),
        ]);

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/ai-settings/test', [
            'openrouter_api_key' => 'sk-or-v1-new-key',
            'openrouter_model' => OpenRouterChatService::DEFAULT_MODEL,
        ]);

        $response->assertSessionHas('success');
        $this->assertStringContainsString('Connection successful', session('success'));
    }

    public function test_admin_test_connection_reports_api_errors(): void
    {
        Http::fake([
            'openrouter.ai/*' => Http::response(['error' => ['message' => 'Invalid API Key']], 401),
        ]);

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/admin/ai-settings/test', [
            'openrouter_api_key' => 'sk-or-v1-bad-key',
            'openrouter_model' => OpenRouterChatService::DEFAULT_MODEL,
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Invalid API Key', session('error'));
    }
}

<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin client for the Groq API (OpenAI-compatible chat completions),
 * configured entirely from the admin "AI Settings" page (settings table:
 * groq_api_key / groq_model / ai_enabled). Used by the chatbot as a
 * smart fallback: precise account questions (due dates, fines, ...) are
 * still answered by the rule-based ChatbotIntentResolver from live DB
 * data; anything open-ended (book recommendations, learning advice,
 * general library questions) is handed to the LLM with library context.
 */
class GroqChatService
{
    private const API_BASE = 'https://api.groq.com/openai/v1';

    /**
     * Models offered in the admin dropdown. A curated list (rather than a
     * live API call) so the page renders even before a key is configured;
     * extend it here as Groq adds models.
     */
    public const MODELS = [
        'llama-3.3-70b-versatile' => 'Llama 3.3 70B Versatile (recommended)',
        'llama-3.1-8b-instant' => 'Llama 3.1 8B Instant (fastest)',
        'openai/gpt-oss-120b' => 'GPT-OSS 120B',
        'openai/gpt-oss-20b' => 'GPT-OSS 20B',
        'qwen/qwen3-32b' => 'Qwen 3 32B',
        'moonshotai/kimi-k2-instruct' => 'Kimi K2 Instruct',
        'deepseek-r1-distill-llama-70b' => 'DeepSeek R1 Distill Llama 70B',
        'gemma2-9b-it' => 'Gemma 2 9B',
    ];

    public function isConfigured(): bool
    {
        return Setting::get('ai_enabled') === '1' && $this->apiKey() !== null;
    }

    /** Decrypts the stored API key; null when unset or undecryptable (e.g. APP_KEY changed). */
    public function apiKey(): ?string
    {
        $encrypted = Setting::get('groq_api_key');

        if (! $encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    public function model(): string
    {
        return Setting::get('groq_model', 'llama-3.3-70b-versatile');
    }

    /**
     * Answer an open-ended member question with library context.
     * Returns null on any failure so the caller can fall back to the
     * rule-based canned response instead of surfacing an API error.
     */
    public function answer(User $user, string $message): ?string
    {
        try {
            $response = Http::withToken($this->apiKey())
                ->timeout(20)
                ->post(self::API_BASE.'/chat/completions', [
                    'model' => $this->model(),
                    'messages' => [
                        ['role' => 'system', 'content' => $this->systemPrompt($user)],
                        ['role' => 'user', 'content' => $message],
                    ],
                    'temperature' => 0.6,
                    // Kept small on purpose: answers should read like a quick
                    // chat with a human librarian, not an essay.
                    'max_tokens' => 300,
                ]);

            if ($response->failed()) {
                Log::warning('Groq chat completion failed', ['status' => $response->status(), 'body' => $response->body()]);

                return null;
            }

            $text = $this->cleanResponse($response->json('choices.0.message.content') ?? '');

            return $text !== '' ? $text : null;
        } catch (Throwable $e) {
            Log::warning('Groq chat completion threw', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Small real request to verify the key + selected model actually work,
     * for the admin "Test Connection" button. Unlike answer(), this
     * surfaces the exact error so the admin can fix their configuration.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(string $apiKey, string $model): array
    {
        try {
            $start = microtime(true);

            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post(self::API_BASE.'/chat/completions', [
                    'model' => $model,
                    'messages' => [['role' => 'user', 'content' => 'Reply with the single word: OK']],
                    'max_tokens' => 10,
                ]);

            $ms = (int) ((microtime(true) - $start) * 1000);

            if ($response->successful()) {
                $reply = trim($response->json('choices.0.message.content') ?? '');

                return ['ok' => true, 'message' => "Connection successful ({$ms} ms). Model \"{$model}\" replied: \"{$reply}\""];
            }

            $apiError = $response->json('error.message') ?? $response->body();

            return ['ok' => false, 'message' => "Groq returned HTTP {$response->status()}: {$apiError}"];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach the Groq API: '.$e->getMessage()];
        }
    }

    /**
     * Reasoning models (DeepSeek R1, Qwen 3, ...) prepend their internal
     * chain-of-thought wrapped in <think>...</think> tags. Members should
     * only ever see the final answer, so strip those blocks (including an
     * unterminated one, where we drop everything after the opening tag).
     */
    private function cleanResponse(string $text): string
    {
        $text = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $text);
        $text = preg_replace('/<think>[\s\S]*$/i', '', $text);

        // The widget renders plain text, so markdown emphasis/heading
        // characters would show up literally - unwrap them. (The prompt
        // asks for no markdown, but models still slip it in sometimes.)
        $text = preg_replace('/\*{1,2}([^*\n]+)\*{1,2}/', '$1', $text);
        $text = preg_replace('/^#{1,6}\s*/m', '', $text);

        return trim($text);
    }

    /**
     * Gives the model everything it needs to act as this library's
     * assistant: the business rules, a compact snapshot of the catalog
     * (so recommendations point at books we actually own), and who it is
     * talking to.
     */
    private function systemPrompt(User $user): string
    {
        $catalog = Book::orderBy('genre')
            ->limit(80)
            ->get(['title', 'author', 'genre'])
            ->map(fn (Book $b) => "- {$b->title} by {$b->author} ({$b->genre})")
            ->implode("\n");

        $tier = $user->activeMembership?->tier;
        $memberContext = $tier
            ? "They are on the {$tier->name} plan ({$tier->max_books} books at a time, {$tier->loan_period_days} days per loan)."
            : 'They do not currently have an active membership.';

        return <<<PROMPT
You are the AI Librarian of the Smart University Library, chatting with a member in a small chat
widget. Reply like a friendly human librarian at the desk would: SHORT and specific.

Style rules (important):
- Simple questions: answer in 1-2 short sentences, like a chat message.
- Recommendations or anything with multiple items: give a one-line intro, then 2-4 items,
  EACH ON ITS OWN LINE in the form "- Title by Author - a few words on why". Never cram
  several titles into one paragraph.
- Steps/instructions: one short numbered step per line (1. 2. 3.), max 4 steps.
- No markdown formatting (**, #, tables) - just plain text, hyphens, and line breaks.
- No preamble like "Great question!", no restating the question, no closing filler like
  "Let me know if you need anything else".
- It's a chat: if the request is vague, ask one short clarifying question instead of guessing.

You may answer anything related to the library, books, reading, studying, and learning: recommend
books, suggest what to read to learn a topic, explain library policies, and give study advice.
Politely decline unrelated requests (e.g. writing code for assignments, current news).

Library policies you can reference:
- Membership tiers: Basic (2 books, 7 days, free), Standard (5 books, 14 days, 200 Tk/yr), Premium (10 books, 30 days, 500 Tk/yr). Members upgrade from the Membership page.
- Late fines: 5 Tk/day for days 1-3 late, 10 Tk/day for days 4-10, 20 Tk/day from day 11.
- Reservations: request from a book's catalog page, a librarian approves; max 3 people per queue; pickup is due by the next 8 PM.
- Lost books: replace the same title, or pay market price + 20% processing charge.

You are talking to {$user->name}, a library member. {$memberContext}

Books currently in our catalog (recommend from these when possible, and say a title is "in our catalog"; you may also suggest well-known books we don't stock, but say so):
{$catalog}
PROMPT;
    }
}

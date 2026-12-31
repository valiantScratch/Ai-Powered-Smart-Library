<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Client for the OpenRouter API (OpenAI-compatible chat completions),
 * configured entirely from the admin "AI Settings" page (settings table:
 * openrouter_api_key / openrouter_model / ai_enabled).
 *
 * OpenRouter is a router in front of many providers, and a number of
 * models are offered on a FREE tier - those are the ones this project
 * uses, identified by the ":free" suffix on the model id. The admin
 * dropdown is populated from OpenRouter's live model list when a key is
 * configured (so it never goes stale as free models come and go) and
 * falls back to the curated list below otherwise.
 *
 * Used by the chatbot as its outermost layer: precise account questions
 * (due dates, fines, ...) are answered by the rule-based
 * ChatbotIntentResolver from live DB data, library policy comes from the
 * LibraryKnowledgeBase, and only what is left - open reading questions -
 * is handed to the LLM, with the knowledge base and catalogue as grounding.
 */
class OpenRouterChatService
{
    private const API_BASE = 'https://openrouter.ai/api/v1';

    /** How long the live model list is cached before being re-fetched. */
    private const MODEL_CACHE_MINUTES = 360;

    /** Bumped when the shape of the cached list changes (free-only -> every model). */
    private const MODEL_CACHE_KEY = 'openrouter.models.v2';

    /**
     * Last-resort list, used only when OpenRouter itself can't be reached.
     * It is a snapshot (2026-07-27) and WILL go stale - OpenRouter adds and
     * retires free models constantly - which is exactly why the dropdown is
     * normally driven by the live list below.
     */
    public const FALLBACK_MODELS = [
        'openai/gpt-oss-20b:free' => 'OpenAI: gpt-oss-20b (free)',
        'nvidia/nemotron-3-ultra-550b-a55b:free' => 'NVIDIA: Nemotron 3 Ultra (free)',
        'nvidia/nemotron-3-super-120b-a12b:free' => 'NVIDIA: Nemotron 3 Super (free)',
        'nvidia/nemotron-3-nano-30b-a3b:free' => 'NVIDIA: Nemotron 3 Nano 30B A3B (free)',
        'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free' => 'NVIDIA: Nemotron 3 Nano Omni (free)',
        'nvidia/nemotron-nano-12b-v2-vl:free' => 'NVIDIA: Nemotron Nano 12B 2 VL (free)',
        'nvidia/nemotron-nano-9b-v2:free' => 'NVIDIA: Nemotron Nano 9B V2 (free)',
        'nvidia/nemotron-3.5-content-safety:free' => 'NVIDIA: Nemotron 3.5 Content Safety (free)',
        'google/gemma-4-31b-it:free' => 'Google: Gemma 4 31B (free)',
        'google/gemma-4-26b-a4b-it:free' => 'Google: Gemma 4 26B A4B (free)',
        'inclusionai/ling-3.0-flash:free' => 'Ling-3.0-flash (free)',
        'cohere/north-mini-code:free' => 'Cohere: North Mini Code (free)',
        'poolside/laguna-m.1:free' => 'Poolside: Laguna M.1 (free)',
        'poolside/laguna-s-2.1:free' => 'Poolside: Laguna S 2.1 (free)',
        'poolside/laguna-xs-2.1:free' => 'Poolside: Laguna XS 2.1 (free)',
    ];

    /**
     * A capable general-purpose model with a large context window (the
     * system prompt carries a snapshot of the whole catalogue), verified
     * working on the free tier on 2026-07-27.
     */
    public const DEFAULT_MODEL = 'nvidia/nemotron-3-super-120b-a12b:free';

    /**
     * Tried, in order, when the admin's chosen model doesn't answer.
     *
     * Free models are shared capacity: a 429 or a provider hiccup on one of
     * them says nothing about the others, and a member asking for a book
     * recommendation shouldn't care which model served it. All free, so a
     * failover can never spend an admin's credits.
     */
    public const BACKUP_MODELS = [
        'nvidia/nemotron-3-super-120b-a12b:free',
        'openai/gpt-oss-20b:free',
        'nvidia/nemotron-nano-9b-v2:free',
    ];

    /**
     * Models that are NOT general chat models - content classifiers,
     * code-completion models and the like. They are still offered (the
     * dropdown lists everything OpenRouter has) but grouped separately so
     * nobody points the librarian chatbot at a moderation classifier and
     * wonders why the answers are nonsense.
     */
    private const SPECIALISED_PATTERNS = [
        'content-safety', 'guard', 'moderation', 'embed', 'rerank', 'code', 'coder', 'laguna',
    ];

    public const GROUP_GENERAL = 'General purpose - recommended for the chatbot';

    public const GROUP_SPECIALISED = 'Specialised models (code, safety, classifiers)';

    /** Set when OpenRouter refuses the key itself, which no other model will fix. */
    private bool $keyRejected = false;

    public function __construct(private readonly LibraryKnowledgeBase $knowledgeBase) {}

    public function isConfigured(): bool
    {
        return Setting::get('ai_enabled') === '1' && $this->apiKey() !== null;
    }

    /** Decrypts the stored API key; null when unset or undecryptable (e.g. APP_KEY changed). */
    public function apiKey(): ?string
    {
        $encrypted = Setting::get('openrouter_api_key');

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
        return Setting::get('openrouter_model', self::DEFAULT_MODEL);
    }

    /**
     * Every FREE chat model OpenRouter currently serves, as a flat
     * id => label map. The stored model is always included even if
     * OpenRouter has since dropped it, so the dropdown can't silently
     * change the admin's choice.
     *
     * Free-only is a deliberate product decision, not a limitation: this
     * project must cost nothing to run, and a paid model in the list is one
     * mis-click away from spending real money on every chatbot reply.
     *
     * @return array<string, string> model id => label
     */
    public function availableModels(): array
    {
        $models = $this->fetchModels() ?: self::FALLBACK_MODELS;

        $current = Setting::get('openrouter_model');

        if ($current && ! isset($models[$current])) {
            $models = [$current => $current.' (currently selected)'] + $models;
        }

        return $models;
    }

    /**
     * The same list split into optgroups for the settings dropdown:
     * general chat models first, specialised ones (code completion,
     * content classifiers) after.
     *
     * @return array<string, array<string, string>> group name => [id => label]
     */
    public function groupedModels(): array
    {
        $groups = [self::GROUP_GENERAL => [], self::GROUP_SPECIALISED => []];

        foreach ($this->availableModels() as $id => $label) {
            $group = $this->isSpecialised($id, $label) ? self::GROUP_SPECIALISED : self::GROUP_GENERAL;
            $groups[$group][$id] = $label;
        }

        return array_filter($groups);
    }

    private function isSpecialised(string $id, string $label): bool
    {
        $haystack = strtolower($id.' '.$label);

        foreach (self::SPECIALISED_PATTERNS as $pattern) {
            if (str_contains($haystack, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /** ":free" is OpenRouter's own marker for a model that costs nothing to call. */
    public function isFree(string $id, string $label = ''): bool
    {
        return str_ends_with($id, ':free') || str_contains(strtolower($label), '(free)');
    }

    /** True when the dropdown is showing OpenRouter's live list rather than the built-in snapshot. */
    public function hasLiveModelList(): bool
    {
        return $this->fetchModels() !== null;
    }

    /** Drops the cached model list so the next page load re-fetches it. */
    public function forgetCachedModels(): void
    {
        Cache::forget(self::MODEL_CACHE_KEY);
    }

    /**
     * OpenRouter's model catalogue is a PUBLIC endpoint - no API key
     * needed - so the dropdown shows the real, current line-up even before
     * an admin has pasted a key. That matters more than it sounds: models
     * come and go constantly, and a hard-coded list goes stale within weeks
     * and offers models that no longer exist.
     *
     * @return array<string, string>|null null when the list can't be fetched
     */
    private function fetchModels(): ?array
    {
        return Cache::remember(self::MODEL_CACHE_KEY, now()->addMinutes(self::MODEL_CACHE_MINUTES), function () {
            try {
                $request = Http::timeout(15);

                // The key isn't required, but sending it when we have one
                // lets OpenRouter show any models unlocked for this account.
                if ($key = $this->apiKey()) {
                    $request = $request->withToken($key);
                }

                $response = $request->get(self::API_BASE.'/models');

                if ($response->failed()) {
                    return null;
                }

                $models = [];

                foreach ($response->json('data') ?? [] as $model) {
                    $id = $model['id'] ?? null;

                    // ":free" is OpenRouter's own marker for a model that
                    // costs nothing to call - the only ones this project uses.
                    if (! $id || ! $this->isFree($id)) {
                        continue;
                    }

                    // Anything that can't reply in text (image/audio-only
                    // output) is useless to a chat widget.
                    $outputs = $model['architecture']['output_modalities'] ?? ['text'];

                    if (! in_array('text', $outputs, true)) {
                        continue;
                    }

                    $label = $model['name'] ?? $id;

                    if ($context = $model['context_length'] ?? null) {
                        $label .= ' - '.$this->formatContext((int) $context).' context';
                    }

                    $models[$id] = $label;
                }

                asort($models);

                return $models ?: null;
            } catch (Throwable $e) {
                Log::warning('Could not fetch the OpenRouter model list', ['error' => $e->getMessage()]);

                return null;
            }
        });
    }

    private function formatContext(int $tokens): string
    {
        return $tokens >= 1000 ? round($tokens / 1000).'K' : (string) $tokens;
    }

    /**
     * Answer an open-ended member question with library context.
     *
     * $history is the recent conversation (oldest first) so follow-ups
     * like "any more like that?" actually work - without it every question
     * was answered in isolation, which was the chatbot's most visible bug.
     *
     * Returns null on any failure so the caller can fall back to the
     * rule-based canned response instead of surfacing an API error.
     *
     * @param  array<int, array{message: string, response: string}>  $history
     */
    public function answer(User $user, string $message, array $history = []): ?string
    {
        $messages = [['role' => 'system', 'content' => $this->systemPrompt($user, $message)]];

        foreach ($history as $exchange) {
            $messages[] = ['role' => 'user', 'content' => $exchange['message']];
            // Truncated on purpose. A model imitates the shape of the
            // previous assistant turns far more readily than it follows the
            // system prompt, and our rule-based answers are long plain-text
            // listings - replaying them in full taught the model to reply in
            // prose, which is why a member with chat history got worse
            // formatting than someone chatting for the first time.
            $messages[] = ['role' => 'assistant', 'content' => Str::limit($exchange['response'], 240)];
        }

        // Repeating the format rules AFTER the history is what makes them
        // win over it: the last instruction is the one models weight most.
        if ($history !== []) {
            $messages[] = ['role' => 'system', 'content' => $this->formatReminder()];
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        $this->keyRejected = false;

        foreach ($this->modelsToTry() as $model) {
            $answer = $this->complete($model, $messages);

            if ($answer !== null) {
                return $answer;
            }

            // A rejected key is rejected for every model - trying the rest
            // just makes the member wait three times as long for the same
            // failure.
            if ($this->keyRejected) {
                break;
            }
        }

        return null;
    }

    /** The format rules again, short, for after the conversation history. */
    private function formatReminder(): string
    {
        return 'Formatting reminder for your next reply, regardless of how the earlier replies above were written: '
            .'plain text only, no markdown, no tables. If you recommend books, put each one on its own line as '
            .'"- Title | Author | one short reason", 2-4 of them, nothing else on those lines. Otherwise answer in '
            .'1-2 short sentences.';
    }

    /**
     * The admin's model first, then the free backups - a rate-limited free
     * model is the single most common reason an answer doesn't arrive, and
     * it clears by simply asking a different one.
     *
     * @return array<int, string>
     */
    private function modelsToTry(): array
    {
        $chosen = $this->model();

        return array_values(array_unique(array_merge([$chosen], self::BACKUP_MODELS)));
    }

    /**
     * One completion call. Returns null (never throws) on any kind of
     * failure so the caller can move on to the next model or to a local
     * answer.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function complete(string $model, array $messages): ?string
    {
        try {
            $response = $this->request()
                ->timeout(30)
                // Transient trouble (a dropped connection, a rate limit, a
                // busy provider) is worth one immediate retry; a rejected
                // key or an unknown model is not - retrying that only makes
                // the member wait. throw:false keeps the final failure a
                // normal response we can inspect below.
                ->retry(2, 300, when: fn (Throwable $e) => $this->isTransient($e), throw: false)
                ->post(self::API_BASE.'/chat/completions', [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => 0.6,
                    // Answers should read like a quick chat with a human
                    // librarian, not an essay - but the budget can't be as
                    // tight as that suggests. Several free models think out
                    // loud by default and those reasoning tokens come out of
                    // max_tokens, so too small a number returns an EMPTY
                    // answer. (Asking OpenRouter to disable reasoning is not
                    // the fix: models that make it mandatory reject the
                    // request outright with a 400.) Brevity is enforced by
                    // the system prompt instead; this is just headroom.
                    'max_tokens' => 1200,
                ]);

            if ($response->failed()) {
                $this->keyRejected = in_array($response->status(), [401, 403], true);

                Log::warning('OpenRouter chat completion failed', [
                    'model' => $model,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            // OpenRouter can return HTTP 200 with an error body (e.g. the
            // free tier's rate limit); treating that as a valid answer used
            // to show members an empty reply.
            if ($error = $response->json('error.message')) {
                Log::warning('OpenRouter returned an error payload', ['model' => $model, 'error' => $error]);

                return null;
            }

            $text = $this->cleanResponse($response->json('choices.0.message.content') ?? '');

            return $text !== '' ? $text : null;
        } catch (Throwable $e) {
            Log::warning('OpenRouter chat completion threw', ['model' => $model, 'error' => $e->getMessage()]);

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

            $response = $this->request($apiKey)
                ->timeout(30)
                ->post(self::API_BASE.'/chat/completions', [
                    'model' => $model,
                    'messages' => [['role' => 'user', 'content' => 'Reply with the single word: OK']],
                    // Roomy for a one-word reply: a reasoning model has to
                    // think before it answers, and running out of budget
                    // mid-thought looks exactly like a broken API key.
                    'max_tokens' => 800,
                ]);

            $ms = (int) ((microtime(true) - $start) * 1000);

            if ($response->successful() && ! $response->json('error.message')) {
                $reply = trim($this->cleanResponse($response->json('choices.0.message.content') ?? ''));

                return ['ok' => true, 'message' => "Connection successful ({$ms} ms). Model \"{$model}\" replied: \"{$reply}\""];
            }

            $apiError = $response->json('error.message') ?? $response->body();

            // OpenRouter reports an upstream provider's failure inside a 200
            // response, so quoting the HTTP status there ("HTTP 200: error")
            // reads as nonsense. Say what actually happened instead.
            if ($response->successful()) {
                return ['ok' => false, 'message' => "The model \"{$model}\" is reachable but the provider refused the request: {$apiError} "
                    .'Free models are shared capacity - try again shortly, or pick another model.'];
            }

            return ['ok' => false, 'message' => "OpenRouter returned HTTP {$response->status()}: {$apiError}"];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Could not reach the OpenRouter API: '.$e->getMessage()];
        }
    }

    /**
     * Worth retrying: a dropped connection, a rate limit (429 - the normal
     * state of free shared capacity), or a provider-side 5xx. Not worth
     * retrying: a bad key, an unknown model, a malformed request.
     */
    private function isTransient(Throwable $e): bool
    {
        if ($e instanceof \Illuminate\Http\Client\RequestException) {
            $status = $e->response->status();

            return $status === 429 || $status >= 500;
        }

        return true;
    }

    /**
     * OpenRouter asks callers to identify themselves with HTTP-Referer and
     * X-Title; requests without them are more aggressively rate-limited on
     * the free tier.
     */
    private function request(?string $apiKey = null): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken($apiKey ?? $this->apiKey())
            ->withHeaders([
                'HTTP-Referer' => config('app.url'),
                'X-Title' => config('app.name'),
            ]);
    }

    /**
     * Reasoning models (DeepSeek R1, Qwen QwQ, ...) prepend their internal
     * chain-of-thought wrapped in <think>...</think> tags. Members should
     * only ever see the final answer, so strip those blocks (including an
     * unterminated one, where we drop everything after the opening tag).
     */
    private function cleanResponse(string $text): string
    {
        $text = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $text);
        $text = preg_replace('/<think>[\s\S]*$/i', '', $text);

        // The widget renders plain text, so markdown characters would show
        // up literally - unwrap them. The prompt asks for no markdown, but
        // every model slips some in, and which flavour it slips in changes
        // with the model, which is exactly why this normalising step (and
        // not a stricter prompt) is what keeps answers looking organised.
        $text = preg_replace('/\*\*([^*\n]+)\*\*/', '$1', $text);          // **bold**
        $text = preg_replace('/__([^_\n]+)__/', '$1', $text);              // __bold__
        $text = preg_replace('/(?<!\S)\*([^*\n]+)\*(?!\S)/', '$1', $text); // *italic*
        $text = preg_replace('/`{1,3}([^`\n]+)`{1,3}/', '$1', $text);      // `code`
        $text = preg_replace('/\[([^\]\n]+)\]\([^)\n]*\)/', '$1', $text);  // [label](url)
        $text = preg_replace('/^#{1,6}\s*/m', '', $text);                  // # heading
        $text = preg_replace('/^\s*[*+•·]\s+/mu', '- ', $text);            // bullet variants
        $text = preg_replace('/^\s*[-–—]{3,}\s*$/m', '', $text);           // --- rules
        // A markdown table separator row (|---|:--:|) is pure noise; the
        // rows themselves are turned into cards by ChatbotPresenter.
        $text = preg_replace('/^\s*\|[\s:|-]*\|\s*$/m', '', $text);
        $text = preg_replace('/^\s*(answer|response)\s*:\s*/im', '', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * Gives the model everything it needs to act as this library's
     * assistant: the knowledge base articles most relevant to what was
     * asked (so it quotes OUR rules instead of inventing library policy),
     * a compact snapshot of the catalogue (so recommendations point at
     * books we actually own), and who it is talking to.
     */
    private function systemPrompt(User $user, string $question = ''): string
    {
        // Only titles we can actually lend are worth recommending, so the
        // snapshot is ordered by how many copies are on the shelf.
        $catalog = Book::orderBy('genre')
            ->orderBy('title')
            ->limit(80)
            ->get(['title', 'author', 'genre'])
            ->map(fn (Book $b) => "- {$b->title} by {$b->author} ({$b->genre})")
            ->implode("\n");

        $tier = $user->activeMembership?->tier;
        $memberContext = $tier
            ? "They are on the {$tier->name} plan ({$tier->max_books} books at a time, {$tier->loan_period_days} days per loan)."
            : 'They do not currently have an active membership.';

        // The library's real rules, straight from the knowledge base, with
        // the articles closest to this question first. Everything the model
        // says about policy has to come from here - it is the same text the
        // chatbot answers policy questions with when there is no LLM.
        $knowledge = $this->knowledgeBase->contextFor($question);

        return <<<PROMPT
You are the AI Librarian of the Smart University Library, chatting with a member in a small chat
widget. Reply like a friendly human librarian at the desk would: SHORT and specific.

FORMAT RULES - the app parses your answer into cards and rows, so the shape matters as much as
the words. Follow them exactly, whatever your usual style is:
- Simple questions: 1-2 short sentences. No headings, no lists, no sign-off.
- RECOMMENDING BOOKS: one short intro line, then 2-4 books, each on ITS OWN LINE, in exactly
  this pipe format:
      - Title | Author | one short line on why it fits
  Exactly two pipes per line. No quotes around the title, nothing after the reason, no blank
  lines between them, and never several titles inside one paragraph. Example:
      Three you might like:
      - Sapiens | Yuval Noah Harari | big-picture history of our species
      - Clean Code | Robert C. Martin | the habits behind readable code
  Each of those lines becomes a book card showing live availability from our shelves.
- Steps or instructions: one short step per line, numbered 1. 2. 3., at most 4 steps.
- Plain text only. No markdown at all: no **bold**, no # headings, no tables, no | table rows,
  no nested bullets, no emoji.
- No preamble ("Great question!"), no restating the question, no closing filler ("Let me know
  if you need anything else").
- If the request is vague, ask ONE short clarifying question instead of guessing.
- Earlier messages in this conversation are given to you - use them so follow-ups like "any
  more like that?" make sense.

You may answer anything related to the library, books, reading, studying and learning: recommend
books, suggest what to read to learn a topic, explain library policies, give study advice.
Politely decline unrelated requests (e.g. writing code for assignments, current news).

THIS LIBRARY'S RULES - answer policy questions ONLY from the following, word for word in
substance. Never invent a rule, a fee, a deadline or a page that is not written here; if it is
not covered, say the member should ask a librarian.
{$knowledge}

You are talking to {$user->name}, a library member. {$memberContext}

Books currently in our catalog. Recommend from these whenever you can - the app checks every
title you name against this catalogue and shows the member whether it is on the shelf, so you
do NOT need to say "in our catalog" yourself. You may also suggest well-known books we don't
stock; those are labelled automatically too.
{$catalog}
PROMPT;
    }
}

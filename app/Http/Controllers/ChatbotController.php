<?php

namespace App\Http\Controllers;

use App\Models\ChatbotLog;
use App\Services\ChatbotIntentResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Single JSON endpoint behind the floating chatbot widget (see
 * resources/views/chatbot/widget.blade.php). Every exchange is logged to
 * chatbot_logs both as a chat history for the member and as evidence of
 * what the bot can answer for the project demo.
 */
class ChatbotController extends Controller
{
    /**
     * Recent chat history for the logged-in user, so the widget can
     * restore the conversation after a reload or page navigation.
     * Limited to the last 15 exchanges from the past 24 hours - enough
     * to feel continuous without replaying week-old conversations.
     */
    public function history(Request $request): JsonResponse
    {
        // Ordered by id, not created_at: several chat messages can land in
        // the same second, and id is the only tie-breaker that preserves
        // the true conversation order.
        $exchanges = $request->user()->chatbotLogs()
            ->where('created_at', '>=', now()->subDay())
            ->latest('id')
            ->take(15)
            ->get(['message', 'response', 'blocks'])
            ->reverse()
            ->values()
            ->map(fn (ChatbotLog $log) => [
                'message' => $log->message,
                'response' => $log->response,
                // Replaying the stored blocks restores the conversation
                // looking exactly as it did; older rows have none and fall
                // back to the plain-text bubble.
                'blocks' => $log->blocks ?: [['type' => 'text', 'text' => $log->response]],
            ]);

        return response()->json($exchanges);
    }

    public function ask(Request $request, ChatbotIntentResolver $resolver): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $user = $request->user();

        try {
            $result = $resolver->resolve($user, $validated['message'], $this->recentExchanges($user));
        } catch (Throwable $e) {
            // A broken intent handler (a missing relation, a bad date, ...)
            // used to surface as a raw 500 and an unexplained "could not
            // reach the server" in the widget. Log it and keep chatting.
            Log::error('Chatbot failed to answer', ['user' => $user->id, 'error' => $e->getMessage()]);

            $message = 'Sorry, something went wrong while I was looking that up. Please try again in a moment.';

            return response()->json([
                'intent' => 'error',
                'response' => $message,
                'blocks' => [['type' => 'text', 'text' => $message]],
            ], 200);
        }

        ChatbotLog::create([
            'user_id' => $user->id,
            'message' => $validated['message'],
            'matched_intent' => $result['intent'],
            'response' => $result['response'],
            'blocks' => $result['blocks'] ?? null,
        ]);

        return response()->json($result);
    }

    /**
     * The last few exchanges, passed to the LLM as conversation context so
     * follow-ups ("any more like that?") make sense. Only genuine
     * back-and-forth is included - replaying canned "I'm not sure how to
     * help" answers just teaches the model to repeat them.
     *
     * @return array<int, array{message: string, response: string}>
     */
    private function recentExchanges(\App\Models\User $user): array
    {
        return $user->chatbotLogs()
            ->where('created_at', '>=', now()->subHour())
            ->whereNotIn('matched_intent', ['unrecognized', 'ai_unavailable', 'error'])
            ->latest('id')
            ->take(4)
            ->get(['message', 'response'])
            ->reverse()
            ->map(fn (ChatbotLog $log) => ['message' => $log->message, 'response' => $log->response])
            ->values()
            ->all();
    }
}

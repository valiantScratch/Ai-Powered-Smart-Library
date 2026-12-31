<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\OpenRouterChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

/**
 * Admin "AI Settings" page: connects the chatbot's LLM layer to OpenRouter.
 * The key is stored ENCRYPTED in the settings table (never shown back in
 * full - only its last 4 characters as a hint), the model is picked from a
 * dropdown of OpenRouter's FREE models, and "Test Connection" makes a real
 * tiny API call so the admin knows immediately whether the key works.
 */
class AiSettingController extends Controller
{
    public function __construct(private readonly OpenRouterChatService $llm) {}

    public function edit(): View
    {
        $storedKey = $this->llm->apiKey();

        $groups = $this->llm->groupedModels();

        return view('admin.ai-settings.edit', [
            'modelGroups' => $groups,
            'modelCount' => array_sum(array_map('count', $groups)),
            'currentModel' => $this->llm->model(),
            'aiEnabled' => Setting::get('ai_enabled') === '1',
            // Only a masked hint ever reaches the browser.
            'keyHint' => $storedKey ? '••••••••'.substr($storedKey, -4) : null,
            'usingLiveModelList' => $this->llm->hasLiveModelList(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $this->validateSettings($request);

        // Leaving the key field blank - or omitting it entirely, which a
        // request that only changes the model does - means "keep the
        // existing key". The unguarded array access here used to 500.
        if (($validated['openrouter_api_key'] ?? null) !== null) {
            Setting::set('openrouter_api_key', Crypt::encryptString($validated['openrouter_api_key']));

            // A different key can see a different set of free models.
            $this->llm->forgetCachedModels();
        }

        Setting::set('openrouter_model', $validated['openrouter_model']);
        Setting::set('ai_enabled', $request->boolean('ai_enabled') ? '1' : '0');

        return redirect()->route('admin.ai-settings.edit')->with('success', 'AI settings saved.');
    }

    /** Re-fetches the model list from OpenRouter instead of using the cached copy. */
    public function refreshModels(): RedirectResponse
    {
        $this->llm->forgetCachedModels();

        return redirect()->route('admin.ai-settings.edit')
            ->with('success', 'Model list refreshed from OpenRouter.');
    }

    /**
     * Tests the values currently in the form (falling back to the stored
     * key when the field is blank), WITHOUT saving anything - so the
     * admin can verify a new key before committing to it.
     */
    public function test(Request $request): RedirectResponse
    {
        $validated = $this->validateSettings($request);

        $apiKey = $validated['openrouter_api_key'] ?? $this->llm->apiKey();

        if (! $apiKey) {
            return back()->withInput()->with('error', 'Enter an OpenRouter API key first (or save one), then test.');
        }

        $result = $this->llm->testConnection($apiKey, $validated['openrouter_model']);

        return back()->withInput()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * The model is validated by shape rather than against a fixed list:
     * OpenRouter's line-up changes over time, and pinning it to a
     * hard-coded enum is exactly what would make this page reject a model
     * the dropdown itself had just offered.
     *
     * The suffix is any variant tag, not just ":free" - OpenRouter also
     * ships ":nitro", ":extended", ":thinking" and others, and rejecting
     * those meant a model listed in the dropdown could not be saved.
     */
    private function validateSettings(Request $request): array
    {
        return $request->validate([
            'openrouter_api_key' => ['nullable', 'string', 'max:255'],
            'openrouter_model' => ['required', 'string', 'max:120', 'regex:/^[\w.\-]+\/[\w.\-]+(:[\w.\-]+)?$/'],
        ], [
            'openrouter_model.regex' => 'Choose a model from the list (OpenRouter ids look like "vendor/model-name" or "vendor/model-name:free").',
        ]);
    }
}

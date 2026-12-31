@extends('layouts.app')

@section('title', 'AI Settings')

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">OpenRouter API Connection</div>
                <div class="card-body">
                    <p class="text-muted small">
                        Connecting OpenRouter upgrades the AI Librarian chatbot: account questions
                        (due dates, fines, reservations) are always answered from the database and library
                        policy always comes from the built-in knowledge base, so the AI model only handles the
                        open questions - book recommendations, "what should I read to learn X", reading advice -
                        with this library's rules and catalog given to it as context.
                        Create a free key at <a href="https://openrouter.ai/keys" target="_blank" rel="noopener">openrouter.ai/keys</a>;
                        only models marked <code>:free</code> are offered below, so this costs nothing to run.
                    </p>

                    {{-- One form, two submit buttons: "Save" persists the settings,
                         "Test Connection" (formaction) makes a real API call with the
                         values in the form WITHOUT saving them. --}}
                    <form method="POST" action="{{ route('admin.ai-settings.update') }}">
                        @csrf

                        <div class="mb-3 form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="ai_enabled" name="ai_enabled" value="1"
                                   @checked(old('ai_enabled', $aiEnabled))>
                            <label class="form-check-label" for="ai_enabled">Enable AI answers in the chatbot</label>
                        </div>

                        <div class="mb-3">
                            <label for="openrouter_api_key" class="form-label">OpenRouter API Key</label>
                            <input type="password" class="form-control @error('openrouter_api_key') is-invalid @enderror"
                                   id="openrouter_api_key" name="openrouter_api_key" autocomplete="off"
                                   placeholder="{{ $keyHint ? 'Current key: '.$keyHint.' - leave blank to keep it' : 'sk-or-v1-...' }}">
                            @error('openrouter_api_key') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">
                                Stored encrypted. {{ $keyHint ? 'Leave blank to keep the current key.' : '' }}
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="openrouter_model" class="form-label">
                                Model
                                <span class="badge bg-secondary">{{ $modelCount }} free models</span>
                            </label>
                            <select name="openrouter_model" id="openrouter_model" class="form-select @error('openrouter_model') is-invalid @enderror">
                                @foreach ($modelGroups as $group => $models)
                                    <optgroup label="{{ $group }}">
                                        @foreach ($models as $id => $label)
                                            <option value="{{ $id }}" @selected(old('openrouter_model', $currentModel) === $id)>{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('openrouter_model') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">
                                @if ($usingLiveModelList)
                                    <i class="bi bi-broadcast text-success"></i>
                                    Live list of every <code>:free</code> model OpenRouter currently offers (cached for 6 hours).
                                @else
                                    <i class="bi bi-wifi-off text-warning"></i>
                                    Could not reach OpenRouter - showing the built-in snapshot, which may be out of date.
                                @endif
                                Pick from the first group unless you know what you're doing: the specialised models are
                                code-completion and content-classification models, not conversational ones.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Save Settings</button>
                        <button type="submit" class="btn btn-outline-secondary"
                                formaction="{{ route('admin.ai-settings.test') }}">
                            <i class="bi bi-plug"></i> Test Connection
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.ai-settings.refresh-models') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm px-0">
                            <i class="bi bi-arrow-clockwise"></i> Refresh the model list from OpenRouter
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">How it works</div>
                <div class="card-body small">
                    <ul class="mb-0">
                        <li class="mb-2"><strong>Test Connection</strong> sends a tiny real request with the key/model
                            in the form (nothing is saved) and reports the exact result and latency.</li>
                        <li class="mb-2">The chatbot answers in three layers: <strong>account questions</strong> from the
                            database, <strong>library policy</strong> from the built-in knowledge base, and only what is
                            left from the AI model. Turning AI off degrades the first two not at all.</li>
                        <li class="mb-2">If the chosen model is rate-limited or down, the chatbot retries, then tries a
                            couple of free backup models, and finally answers from our own catalogue - a member asking
                            for a recommendation gets books either way, never an error.</li>
                        <li class="mb-2">Every AI answer is logged in <code>chatbot_logs</code> with intent
                            <code>ai_generated</code>, so you can review what the model tells members.</li>
                        <li class="mb-2">The model is given the knowledge base, a snapshot of the catalog and the
                            member's recent messages, so it quotes this library's real rules, recommends titles you
                            actually stock, and follow-up questions make sense.</li>
                        <li>Answers are re-formatted into cards and rows on the way out, so switching model doesn't
                            change how replies look to members.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The chatbot's LLM layer moved from Groq to OpenRouter free models.
//
// A Groq key is worthless on OpenRouter, so the old credentials are
// dropped rather than migrated, and AI is switched off until an admin
// pastes an OpenRouter key under Admin -> AI Settings. The rule-based
// chatbot intents keep working the whole time.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->whereIn('key', ['groq_api_key', 'groq_model'])->delete();

        DB::table('settings')->where('key', 'ai_enabled')->update(['value' => '0']);
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['openrouter_api_key', 'openrouter_model'])->delete();

        DB::table('settings')->where('key', 'ai_enabled')->update(['value' => '0']);
    }
};

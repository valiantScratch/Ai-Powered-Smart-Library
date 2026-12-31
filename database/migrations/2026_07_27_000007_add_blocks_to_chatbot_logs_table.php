<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The chatbot now answers with structured "blocks" (book cards, status
// lists, action buttons) instead of a wall of text. Storing them alongside
// the plain-text reply means reloading the page restores the conversation
// looking exactly as it did, rather than degrading to text.
//
// `response` stays as the canonical plain-text version: it is what gets
// read back to the LLM as conversation context, and the fallback if a
// block type is ever removed.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $table->json('blocks')->nullable()->after('response');
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_logs', function (Blueprint $table) {
            $table->dropColumn('blocks');
        });
    }
};

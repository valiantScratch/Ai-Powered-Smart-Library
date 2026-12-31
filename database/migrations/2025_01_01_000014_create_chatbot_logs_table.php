<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Stores every question asked to the AI Librarian Chatbot and the answer it
// gave, along with which rule-based "intent" was matched (see
// App\Services\ChatbotIntentResolver). Useful both as a chat history for the
// member and as evidence for the project demo of what the bot can answer.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message'); // raw text the user typed
            $table->string('matched_intent')->nullable(); // e.g. 'due_date_lookup', 'fine_lookup', 'unrecognized'
            $table->text('response'); // what the bot replied
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_logs');
    }
};

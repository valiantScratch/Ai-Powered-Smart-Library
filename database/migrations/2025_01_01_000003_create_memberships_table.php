<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A membership is a user's subscription to a tier for a period of time.
// Separating this from `users` lets expiry/renewal have its own lifecycle
// (a user can have multiple historical membership rows over time) and keeps
// the "expired members cannot borrow" rule a simple status check.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_tier_id')->constrained()->restrictOnDelete();
            $table->date('starts_at');
            $table->date('expires_at');

            // Denormalized status flag, recomputed daily by the
            // App\Console\Commands\ExpireMemberships scheduled command by
            // comparing expires_at to today. Storing it (instead of computing
            // on every read) makes "who is currently expired" a cheap query
            // for the notification job and borrow-eligibility checks.
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Append-only audit trail of every Reading Reputation Score change. This
// table is the source of truth; users.reputation_score is just a cached
// running total kept in sync by App\Services\ReputationService so we don't
// have to SUM() this table on every borrow-eligibility check.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reputation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('points'); // positive or negative delta
            $table->string('reason'); // e.g. 'on_time_return', 'late_return', 'lost_book', 'review_submitted'

            // Polymorphic link back to whatever caused this change (a Loan,
            // a Review, a LostBook, a Reservation, ...) so the member's
            // reputation history page can show "why" for each entry.
            $table->nullableMorphs('related');

            $table->unsignedInteger('balance_after'); // snapshot of the running total after this change
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reputation_logs');
    }
};

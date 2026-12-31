<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A lost-book case, opened against a specific loan. Business rule: the
// member either replaces the same book (a fresh book_copies row is created
// for the same title) or pays market price + 20% processing charge — see
// App\Services\LostBookService for the resolution logic.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lost_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_copy_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->enum('resolution_type', ['replacement', 'payment'])->nullable();

            // Snapshot the book's market price at the time the loss is
            // resolved, so a later price change doesn't retroactively alter
            // what this member owed.
            $table->decimal('market_price_snapshot', 8, 2)->nullable();
            $table->decimal('processing_charge', 8, 2)->nullable(); // 20% of market_price_snapshot
            $table->decimal('total_payable', 8, 2)->nullable(); // market_price_snapshot + processing_charge

            // If replaced, the new physical copy created to restore the
            // library's stock for this title.
            $table->foreignId('replacement_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();

            $table->enum('status', ['reported', 'resolved'])->default('reported');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lost_books');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// One fine ledger row per overdue loan. Amounts are produced by
// App\Services\FineCalculator using the graduated (bracketed) daily-rate
// formula from the business rules, not calculated inline here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();

            // Denormalized so "show me all of a member's fines" doesn't need
            // to join through loans every time.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->unsignedInteger('days_late'); // snapshot of days late at calculation time
            $table->decimal('amount', 8, 2); // computed by FineCalculator
            $table->enum('status', ['unpaid', 'paid', 'waived'])->default('unpaid');
            $table->timestamp('paid_at')->nullable();

            // Admin who waived the fine, and why — keeps waivers auditable.
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};

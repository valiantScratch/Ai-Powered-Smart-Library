<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A member's request to move to a (paid) membership tier. Mirrors the
// reservation approval pattern: the member submits a request from the
// Membership page, pays the fee at the library desk, and a librarian
// approves it - only then does MembershipService::assign() actually
// activate the new plan. Free tiers skip this table entirely (activated
// instantly, since there is nothing to pay).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_tier_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('months')->default(12); // requested subscription length

            // Snapshot of the tier's fee at request time, so a later price
            // change doesn't alter what this member was told to pay.
            $table->decimal('fee_amount', 8, 2)->default(0);

            // pending  = submitted, waiting for the member to pay at the desk
            // approved = librarian received payment and activated the plan
            // rejected = librarian declined the request
            // cancelled= the member withdrew the request themselves
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');

            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_requests');
    }
};

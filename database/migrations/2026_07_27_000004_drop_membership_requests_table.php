<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The request/approval workflow is gone: members now buy a plan directly
// and pay for it online, so there is nothing for a librarian to approve.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('membership_requests');
    }

    public function down(): void
    {
        Schema::create('membership_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_tier_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('months')->default(12);
            $table->decimal('fee_amount', 8, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }
};

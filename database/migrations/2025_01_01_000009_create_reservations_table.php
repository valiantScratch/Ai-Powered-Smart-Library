<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FIFO reservation queue, one row per member-per-title reservation attempt.
// Members submit a reservation REQUEST from the catalog (status 'pending');
// a librarian then approves it (joining the actual queue, or holding a copy
// straight away if one is on the shelf) or rejects it. Queue business
// rules: max 3 people waiting per book title, pickup by the requester's next
// local 8 PM closing time once a copy is held, and auto-skip after that cutoff.
// See App\Services\ReservationService.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete(); // reservations are per TITLE, not per copy
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // 1..3, assigned at APPROVAL time (null while the request is
            // still pending), re-sequenced on cancel/expire.
            $table->unsignedTinyInteger('queue_position')->nullable();

            // pending  = submitted by the member, awaiting librarian approval
            // waiting  = approved and in the queue, no copy held yet
            // ready    = a copy is being held for this person to pick up
            // fulfilled= they picked it up and it became a loan
            // expired  = they missed the 24h pickup window
            // cancelled= the member (or staff) cancelled it
            // rejected = a librarian declined the request
            $table->enum('status', ['pending', 'waiting', 'ready', 'fulfilled', 'expired', 'cancelled', 'rejected'])->default('pending');

            $table->timestamp('notified_at')->nullable(); // when they were told a copy is ready (starts the 24h clock)
            $table->timestamp('pickup_deadline')->nullable(); // notified_at + 24 hours
            $table->foreignId('held_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();

            // Which librarian approved/rejected the request, for the audit trail.
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();

            $table->timestamps();

            $table->index(['book_id', 'status', 'queue_position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};

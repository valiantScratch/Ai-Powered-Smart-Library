<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Generic "who did what" trail for the non-functional "audit logging"
// requirement. This is distinct from reputation_logs (which is specifically
// about score changes) — it records administrative/circulation actions like
// issuing a book, recording a payment, or resolving a lost-book case.
// Populated by App\Services\AuditLogger, mostly via model Observers.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Nullable + set-null-on-delete so console/system-triggered
            // actions (e.g. the scheduled overdue-fine job) can still log
            // without requiring a real acting user.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('action'); // e.g. 'book.issued', 'book.returned', 'fine.paid', 'lost_book.reported'
            $table->nullableMorphs('subject'); // the Loan/Fine/LostBook/Reservation this action was about
            $table->string('description')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};

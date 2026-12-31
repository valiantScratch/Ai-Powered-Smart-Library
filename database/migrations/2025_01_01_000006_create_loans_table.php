<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The Book Issue & Return record. One row per borrow transaction for one
// physical copy. This table is a historical ledger and is intentionally
// never soft-deleted, so fines/reputation/audit history stay consistent.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_copy_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the borrower

            // Which admin/librarian processed the issue/return, for the audit trail.
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();

            $table->date('issued_at');
            $table->date('due_at'); // issued_at + membership_tiers.loan_period_days at time of issue
            $table->date('returned_at')->nullable(); // null while the book is still out

            // 'overdue' is set by the daily RecalculateOverdueFines command as
            // a query convenience flag; 'lost' is set when a lost_books case
            // is opened against this loan.
            $table->enum('status', ['active', 'returned', 'lost', 'overdue'])->default('active');

            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};

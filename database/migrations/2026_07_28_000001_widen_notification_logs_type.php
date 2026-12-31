<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `notification_logs.type` was an enum of exactly the five SCHEDULED
 * notification types, which quietly rejected every new one:
 * book_issued, book_returned, reservation_waiting, reservation_rejected,
 * payment_receipt, lost_book_charged, lost_book_resolved, welcome.
 *
 * A plain string instead of an enum, because this column names a kind of
 * email - a list that grows every time the system learns to tell members
 * something new, and an enum makes each of those a schema migration.
 *
 * Widening only: every existing row keeps its value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->string('type', 50)->change();
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->enum('type', [
                'due_reminder', 'overdue_alert', 'fine_notice', 'reservation_ready', 'membership_expiry',
            ])->change();
        });
    }
};

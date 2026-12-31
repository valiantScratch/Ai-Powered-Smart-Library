<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Records every email the Smart Notification System sends, so admins (and
// the student, for their demo/defense) can see a history of what was sent,
// to whom, and why. Business rule: notifications are email-only (no SMS),
// hence there's no separate "channel" abstraction beyond the payload here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // recipient

            $table->enum('type', [
                'due_reminder', 'overdue_alert', 'fine_notice', 'reservation_ready', 'membership_expiry',
            ]);

            $table->nullableMorphs('related'); // the Loan/Fine/Reservation/Membership this notice was about
            $table->timestamp('sent_at')->nullable();
            $table->json('payload')->nullable(); // snapshot of the data used to render the email, useful for debugging/demo
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};

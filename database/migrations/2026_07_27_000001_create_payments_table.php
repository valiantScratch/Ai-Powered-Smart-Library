<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// One row per attempted online transaction. Every payable thing in the
// system (membership subscription, fine, lost-book settlement) funnels
// through this single ledger, so "what has this member paid for?" is one
// query and the SSLCommerz bookkeeping lives in exactly one place.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What is being paid for. Drives which fulfilment routine runs
            // once the gateway confirms the money arrived (PaymentService).
            $table->string('purpose', 20); // membership | fine | lost_book

            // The record being settled: a Fine or a LostBook. Null for a
            // membership purchase, which has no pre-existing row - the
            // Membership only comes into existence once payment succeeds,
            // so the chosen tier/months live in `meta` until then.
            $table->nullableMorphs('payable');

            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('BDT');
            $table->string('status', 20)->default('pending'); // pending | success | failed | cancelled

            // Our own reference, sent to the gateway as tran_id and used to
            // find this row again when the gateway calls us back. Random
            // (not the sequential id) so a callback URL can't be guessed.
            $table->string('transaction_id', 40)->unique();

            // Gateway bookkeeping, filled in as the transaction progresses.
            $table->string('session_key')->nullable();   // sessionkey from the session API
            $table->string('val_id')->nullable();        // validation id used to verify the payment
            $table->string('bank_tran_id')->nullable();
            $table->string('card_type')->nullable();
            $table->text('failure_reason')->nullable();

            // Full decoded gateway payload, kept verbatim for auditing and
            // for the receipt page.
            $table->json('gateway_response')->nullable();

            // Purpose-specific details needed to fulfil the order after a
            // successful payment (e.g. membership_tier_id, months, auto_renew).
            $table->json('meta')->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

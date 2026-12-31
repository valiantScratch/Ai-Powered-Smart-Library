<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Auto-Renewal is now the member's own switch (business rule: "If
// Auto-Renewal is OFF, no automatic payment will be deducted"). It lives on
// the membership row rather than on users so the preference travels with
// the plan it belongs to and is preserved in the membership history.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            // Default off: nobody who signed up under the old rules should
            // suddenly start being billed automatically.
            $table->boolean('auto_renew')->default(false)->after('status');

            // Set when the renewal invoice for this membership has been
            // raised, so the daily sweep doesn't raise a second one.
            $table->timestamp('renewal_invoiced_at')->nullable()->after('auto_renew');
        });
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn(['auto_renew', 'renewal_invoiced_at']);
        });
    }
};

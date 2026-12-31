<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->date('expires_at')->nullable()->change();
        });

        $basicTierId = DB::table('membership_tiers')->where('name', 'Basic')->value('id');

        if ($basicTierId) {
            DB::table('memberships')
                ->where('membership_tier_id', $basicTierId)
                ->where('status', 'active')
                ->update([
                    'expires_at' => null,
                    'auto_renew' => false,
                    'renewal_invoiced_at' => null,
                ]);
        }
    }

    public function down(): void
    {
        DB::table('memberships')
            ->whereNull('expires_at')
            ->update(['expires_at' => now()->addYear()->toDateString()]);

        Schema::table('memberships', function (Blueprint $table) {
            $table->date('expires_at')->nullable(false)->change();
        });
    }
};

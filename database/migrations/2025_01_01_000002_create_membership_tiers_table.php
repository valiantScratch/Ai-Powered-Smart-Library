<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lookup table for the three membership tiers described in the business
// rules (Basic / Standard / Premium). Keeping this as data instead of
// hardcoded constants lets a librarian tune the limits from the admin panel
// without a code change/redeploy.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // 'Basic', 'Standard', 'Premium'
            $table->unsignedTinyInteger('max_books'); // borrow limit, e.g. 2 / 5 / 10
            $table->unsignedTinyInteger('loan_period_days'); // days per loan, e.g. 7 / 14 / 30
            $table->decimal('price', 8, 2)->nullable(); // optional membership fee, not required by spec
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_tiers');
    }
};

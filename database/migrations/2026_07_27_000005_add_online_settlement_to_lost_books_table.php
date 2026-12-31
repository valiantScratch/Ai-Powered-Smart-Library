<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lost-book cases settled by payment are no longer closed at the desk: the
// librarian raises the charge (market price + 20% processing charge), the
// case sits in `awaiting_payment`, and it only becomes `resolved` once the
// member has paid it online through the gateway.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_books', function (Blueprint $table) {
            // Was enum('reported','resolved') - widened for the new
            // intermediate state. A plain string keeps this portable across
            // MySQL and the SQLite database the test suite runs on.
            $table->string('status', 20)->default('reported')->change();

            $table->timestamp('charged_at')->nullable()->after('total_payable');
        });
    }

    public function down(): void
    {
        Schema::table('lost_books', function (Blueprint $table) {
            $table->dropColumn('charged_at');
            $table->enum('status', ['reported', 'resolved'])->default('reported')->change();
        });
    }
};

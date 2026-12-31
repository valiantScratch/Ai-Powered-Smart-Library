<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The waiver system is removed: fines are now settled online through the
// payment gateway only, and no member of staff can write one off.
//
// Existing 'waived' rows are historically settled debts - nobody owes that
// money any more - so they become 'paid' rather than being resurrected as
// 'unpaid'. The original note is preserved so the reason is not lost.
return new class extends Migration
{
    public function up(): void
    {
        // Rewritten row by row rather than in one UPDATE: string
        // concatenation is spelled differently on MySQL and on the SQLite
        // database the test suite runs against.
        foreach (DB::table('fines')->where('status', 'waived')->get() as $fine) {
            DB::table('fines')->where('id', $fine->id)->update([
                'status' => 'paid',
                'paid_at' => $fine->paid_at ?? $fine->updated_at,
                'notes' => trim('[settled under the former waiver system] '.($fine->notes ?? '')),
            ]);
        }

        Schema::table('fines', function (Blueprint $table) {
            $table->dropForeign(['waived_by']);
            $table->dropColumn('waived_by');

            // Was enum('unpaid','paid','waived'); a plain string drops the
            // now-meaningless third value on every database driver.
            $table->string('status', 20)->default('unpaid')->change();
        });
    }

    public function down(): void
    {
        Schema::table('fines', function (Blueprint $table) {
            $table->foreignId('waived_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
            $table->enum('status', ['unpaid', 'paid', 'waived'])->default('unpaid')->change();
        });
    }
};

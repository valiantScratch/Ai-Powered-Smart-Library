<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Extends the default users table (rather than editing the vendor-generated
// migration) with the fields our library system needs: a role for
// admin/member authorization, optional profile info, and a cached
// reputation score (see App\Services\ReputationService for the source of
// truth log that this value is kept in sync with).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 'admin' = librarian/staff who manage the catalog and circulation.
            // 'member' = student/borrower.
            $table->enum('role', ['admin', 'member'])->default('member')->after('email');

            $table->string('phone')->nullable()->after('role');
            $table->string('student_id')->nullable()->unique()->after('phone');

            // Denormalized cache of the member's current reputation points so we
            // can check it cheaply on every borrow request without summing
            // reputation_logs each time. reputation_logs is the audit trail /
            // source of truth; this column is just a fast-read snapshot.
            $table->unsignedInteger('reputation_score')->default(0)->after('student_id');

            // Soft deletes let an admin deactivate an account without breaking
            // foreign keys on historical loans/fines/reviews tied to this user.
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['role', 'phone', 'student_id', 'reputation_score']);
        });
    }
};

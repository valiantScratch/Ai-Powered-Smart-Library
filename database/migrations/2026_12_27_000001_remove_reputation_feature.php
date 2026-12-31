<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reputation_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('reputation_score');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('reputation_score')->default(0)->after('student_id');
        });

        Schema::create('reputation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('points');
            $table->string('reason');
            $table->nullableMorphs('related');
            $table->unsignedInteger('balance_after');
            $table->timestamps();
        });
    }
};

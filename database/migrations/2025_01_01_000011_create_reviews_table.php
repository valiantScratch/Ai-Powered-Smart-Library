<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Business rule: only members who actually borrowed a book may review it.
// The nullable loan_id is the "proof of eligibility" — it points at the
// specific loan that qualifies this user to review this book (see
// App\Policies\ReviewPolicy).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loan_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating'); // 1-5, validated in StoreReviewRequest
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['book_id', 'user_id']); // one review per member per title
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};

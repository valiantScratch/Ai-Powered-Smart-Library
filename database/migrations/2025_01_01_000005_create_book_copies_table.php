<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each row here is one physical, borrowable copy of a `books` title. This is
// the piece of the schema that lets "unique ISBN per title" and "multiple
// copies of the same title" both be true at once: many book_copies rows can
// point at the same books row.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('copy_code')->unique(); // human-scannable accession number, e.g. "9780131103627-0001"

            // Drives every "is a copy available to borrow/reserve" check in
            // the system. Only 'available' copies can be issued or offered
            // to the next person in a reservation queue.
            $table->enum('status', [
                'available', 'on_loan', 'reserved', 'lost', 'damaged', 'withdrawn',
            ])->default('available');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};

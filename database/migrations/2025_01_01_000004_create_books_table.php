<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A "book" here is TITLE-level metadata (one row per ISBN). The library can
// own several physical copies of the same title — those live in the
// separate `book_copies` table (see next migration) so that
// "unique ISBN, multiple copies" falls out naturally from the schema.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn')->unique(); // one title = one ISBN
            $table->string('title');
            $table->string('author');
            $table->string('genre')->nullable();
            $table->string('publisher')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image_path')->nullable();

            // Current market price, used by the Lost Book module to compute
            // the replacement cost (+20% processing charge).
            $table->decimal('market_price', 8, 2)->default(0);

            $table->softDeletes(); // allow "retiring" a title without losing loan/review history
            $table->timestamps();

            $table->index(['title', 'author', 'genre']);
        });

        // Native MySQL full-text index for fast catalog search across
        // title/author/genre, avoiding the need for an external search engine.
        // Guarded to MySQL only: the automated test suite runs migrations
        // against an in-memory SQLite database (see phpunit.xml), which
        // has no FULLTEXT/MATCH...AGAINST support.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE books ADD FULLTEXT books_search_fulltext (title, author, genre)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};

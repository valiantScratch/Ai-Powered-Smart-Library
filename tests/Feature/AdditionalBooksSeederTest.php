<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use Database\Seeders\AdditionalBooksSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdditionalBooksSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_books_are_created_with_covers_and_copies_idempotently(): void
    {
        Storage::fake('public');

        $this->seed(AdditionalBooksSeeder::class);

        $book = Book::where('title', 'The Time Machine')->firstOrFail();
        $this->assertSame(10, Book::count());
        $this->assertSame(3, $book->copies()->count());
        Storage::disk('public')->assertExists($book->cover_image_path);

        $copyCount = BookCopy::count();
        $this->seed(AdditionalBooksSeeder::class);

        $this->assertSame(10, Book::count());
        $this->assertSame($copyCount, BookCopy::count());
    }
}

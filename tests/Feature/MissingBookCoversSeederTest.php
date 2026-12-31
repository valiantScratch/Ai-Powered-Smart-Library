<?php

namespace Tests\Feature;

use App\Models\Book;
use Database\Seeders\MissingBookCoversSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MissingBookCoversSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_covers_only_when_a_book_has_no_existing_cover_file(): void
    {
        Storage::fake('public');
        $missingCover = Book::factory()->create([
            'title' => 'A Sample Book & Its Cover',
            'cover_image_path' => null,
        ]);
        $existingPath = 'book-covers/member-uploaded-cover.jpg';
        Storage::disk('public')->put($existingPath, 'existing cover');
        $existingCover = Book::factory()->create(['cover_image_path' => $existingPath]);

        $this->seed(MissingBookCoversSeeder::class);

        $generatedPath = 'book-covers/catalog-'.$missingCover->id.'.svg';
        $this->assertSame($generatedPath, $missingCover->fresh()->cover_image_path);
        Storage::disk('public')->assertExists($generatedPath);
        $cover = Storage::disk('public')->get($generatedPath);
        $this->assertStringContainsString('A Sample Book &amp;', $cover);
        $this->assertStringContainsString('Its Cover', $cover);
        $this->assertSame($existingPath, $existingCover->fresh()->cover_image_path);
        $this->assertSame('existing cover', Storage::disk('public')->get($existingPath));
    }
}

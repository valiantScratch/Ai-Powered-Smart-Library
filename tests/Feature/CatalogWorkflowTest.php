<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CatalogWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_cover_and_description_can_be_saved_by_an_admin(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.books.store'), [
            'isbn' => '9781234567890',
            'title' => 'A Catalog Book',
            'author' => 'A. Writer',
            'description' => 'A description readers can use to choose this title.',
            'market_price' => 500,
            'initial_copies' => 1,
            'cover_image' => UploadedFile::fake()->createWithContent(
                'cover.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
            ),
        ])->assertRedirect();

        $book = Book::where('isbn', '9781234567890')->firstOrFail();

        $this->assertSame('A description readers can use to choose this title.', $book->description);
        $this->assertNotNull($book->cover_image_path);
        Storage::disk('public')->assertExists($book->cover_image_path);

        URL::forceRootUrl('http://localhost/LMS/public');

        try {
            $this->get('/catalog')
                ->assertOk()
                ->assertSee('src="http://localhost/LMS/public/storage/'.$book->cover_image_path.'"', false);

            $this->get('/catalog/'.$book->id)
                ->assertOk()
                ->assertSee('src="http://localhost/LMS/public/storage/'.$book->cover_image_path.'"', false);
        } finally {
            URL::forceRootUrl(null);
        }
    }

    public function test_reviews_are_allowed_only_after_a_librarian_verifies_the_handover(): void
    {
        Notification::fake();
        $member = $this->makeMember();
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create(['book_id' => $book->id, 'status' => 'on_loan']);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'issued_by' => $admin->id,
            'issued_at' => now()->subDays(3)->toDateString(),
            'due_at' => now()->addDays(4)->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($member)
            ->post(route('member.loans.handover', $loan))
            ->assertRedirect();

        $this->assertNotNull($loan->fresh()->handover_requested_at);

        $this->actingAs($member)
            ->get(route('member.loans.index'))
            ->assertOk()
            ->assertDontSee('Write a Review');

        $this->actingAs($admin)
            ->get(route('admin.loans.index', ['status' => 'handover_pending']))
            ->assertOk()
            ->assertSee('1', false)
            ->assertSee('Approve Handover');

        $this->actingAs($member);
        $this->post(route('member.reviews.store', $book), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.loans.return', $loan))
            ->assertRedirect();

        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame('available', $copy->fresh()->status);

        $this->actingAs($member)
            ->get(route('member.loans.index'))
            ->assertOk()
            ->assertSee('Write a Review')
            ->assertSee(route('catalog.show', $book), false)
            ->assertSee(route('member.reviews.store', $book), false);

        $this->actingAs($member)
            ->post(route('member.reviews.store', $book), [
                'rating' => 5,
                'comment' => 'A great read.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'book_id' => $book->id,
            'user_id' => $member->id,
            'loan_id' => $loan->id,
            'rating' => 5,
        ]);

        $this->actingAs($member)
            ->get(route('member.loans.index'))
            ->assertOk()
            ->assertSee('Reviewed')
            ->assertDontSee('Write a Review');
    }

    public function test_admin_can_delete_a_book_review_from_its_detail_page(): void
    {
        $admin = User::factory()->admin()->create();
        $reviewer = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::create([
            'book_id' => $book->id,
            'user_id' => $reviewer->id,
            'rating' => 4,
            'comment' => 'A thoughtful review.',
        ]);

        $this->actingAs($reviewer)
            ->delete(route('admin.reviews.destroy', $review))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('catalog.show', $book))
            ->assertOk()
            ->assertSee(route('admin.reviews.destroy', $review), false)
            ->assertSee('Delete this review?');

        $this->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect(route('catalog.show', $book));

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_sees_a_members_unresolved_lost_cases_with_their_new_reservation(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $oldBook = Book::factory()->create();
        $oldCopy = BookCopy::factory()->create(['book_id' => $oldBook->id, 'status' => 'lost']);
        $lostLoan = Loan::create([
            'book_copy_id' => $oldCopy->id,
            'user_id' => $member->id,
            'issued_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->subDays(3)->toDateString(),
            'status' => 'lost',
        ]);
        LostBook::create([
            'loan_id' => $lostLoan->id,
            'book_copy_id' => $oldCopy->id,
            'user_id' => $member->id,
            'status' => 'reported',
            'reported_by' => $admin->id,
        ]);

        $newBook = Book::factory()->create();
        Reservation::create([
            'book_id' => $newBook->id,
            'user_id' => $member->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reservations.index'))
            ->assertOk()
            ->assertSee('1 unresolved lost book case');
    }

    private function makeMember(): User
    {
        $tier = MembershipTier::firstOrCreate(
            ['name' => 'Handover Test'],
            ['max_books' => 2, 'loan_period_days' => 7]
        );
        $member = User::factory()->create();

        Membership::create([
            'user_id' => $member->id,
            'membership_tier_id' => $tier->id,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addYear(),
            'status' => 'active',
        ]);

        return $member;
    }
}

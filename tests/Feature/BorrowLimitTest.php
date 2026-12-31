<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\IssueBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Covers the borrowing-eligibility rules from the business spec: expired
 * members can't borrow and the tier's max_books limit is enforced.
 */
class BorrowLimitTest extends TestCase
{
    use RefreshDatabase;

    private function makeMember(int $maxBooks = 2, string $membershipStatus = 'active'): User
    {
        $tier = MembershipTier::create(['name' => 'Basic', 'max_books' => $maxBooks, 'loan_period_days' => 7]);

        $user = User::factory()->create();

        Membership::create([
            'user_id' => $user->id,
            'membership_tier_id' => $tier->id,
            'starts_at' => now()->subDay(),
            'expires_at' => $membershipStatus === 'active' ? now()->addYear() : now()->subDay(),
            'status' => $membershipStatus,
        ]);

        return $user;
    }

    private function makeAvailableCopy(): BookCopy
    {
        $book = Book::factory()->create();

        return BookCopy::factory()->create(['book_id' => $book->id, 'status' => 'available']);
    }

    public function test_member_without_active_membership_cannot_borrow(): void
    {
        $member = $this->makeMember(membershipStatus: 'expired');
        $issuer = User::factory()->admin()->create();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not have an active membership');

        app(IssueBookService::class)->issue($member, $this->makeAvailableCopy(), $issuer);
    }

    public function test_member_can_borrow_up_to_tier_limit_then_is_blocked(): void
    {
        $member = $this->makeMember(maxBooks: 2);
        $issuer = User::factory()->admin()->create();
        $service = app(IssueBookService::class);

        $service->issue($member, $this->makeAvailableCopy(), $issuer);
        $service->issue($member, $this->makeAvailableCopy(), $issuer);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('reached their borrowing limit');

        $service->issue($member, $this->makeAvailableCopy(), $issuer);
    }

    public function test_unavailable_copy_cannot_be_issued(): void
    {
        $member = $this->makeMember();
        $issuer = User::factory()->admin()->create();
        $copy = $this->makeAvailableCopy();
        $copy->update(['status' => 'on_loan']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no longer available');

        app(IssueBookService::class)->issue($member, $copy, $issuer);
    }
}

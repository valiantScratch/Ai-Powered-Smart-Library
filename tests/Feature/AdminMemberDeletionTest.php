<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MembershipController as AdminMembershipController;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMemberDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_permanently_delete_member_with_active_loan_and_lost_book_case(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $tier = MembershipTier::create([
            'name' => 'Basic',
            'max_books' => 2,
            'loan_period_days' => 7,
            'price' => 0,
        ]);
        $membership = Membership::create([
            'user_id' => $member->id,
            'membership_tier_id' => $tier->id,
            'starts_at' => today()->toDateString(),
            'expires_at' => null,
            'status' => 'active',
        ]);
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create([
            'book_id' => $book->id,
            'status' => 'lost',
        ]);
        $loan = Loan::create([
            'user_id' => $member->id,
            'book_copy_id' => $copy->id,
            'issued_at' => today()->subDays(10)->toDateString(),
            'due_at' => today()->subDays(3)->toDateString(),
            'status' => 'lost',
        ]);
        $lostBook = LostBook::create([
            'loan_id' => $loan->id,
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'status' => 'reported',
        ]);
        $payment = Payment::create([
            'user_id' => $member->id,
            'purpose' => Payment::PURPOSE_MEMBERSHIP,
            'amount' => 500,
            'currency' => 'BDT',
            'status' => 'pending',
            'transaction_id' => Payment::newTransactionId(),
            'meta' => ['tier_name' => 'Premium'],
        ]);
        $this->actingAs($admin);

        $response = app(AdminMembershipController::class)
            ->permanentlyDelete($member, app(AuditLogger::class));

        $this->assertSame(route('admin.memberships.index'), $response->getTargetUrl());
        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('memberships', ['id' => $membership->id]);
        $this->assertDatabaseMissing('loans', ['id' => $loan->id]);
        $this->assertDatabaseMissing('lost_books', ['id' => $lostBook->id]);
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'member.permanently_deleted',
        ]);
    }
}

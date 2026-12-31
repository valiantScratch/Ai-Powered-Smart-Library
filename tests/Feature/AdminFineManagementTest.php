<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFineManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_adjust_and_waive_a_finalized_fine_with_audit_history(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $fine = $this->makeFine($member);

        $this->actingAs($admin)
            ->get(route('admin.fines.index'))
            ->assertOk()
            ->assertSee('Manage')
            ->assertSee('Waive fine');

        $this->patch(route('admin.fines.update', $fine), [
            'amount' => '25.00',
            'reason' => 'Corrected after reviewing the return record.',
        ])
            ->assertRedirect();

        $this->assertSame('25.00', $fine->fresh()->amount);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'fine.amount_adjusted',
            'subject_type' => Fine::class,
            'subject_id' => $fine->id,
        ]);

        $this->post(route('admin.fines.waive', $fine), [
            'reason' => 'Approved hardship waiver.',
        ])->assertRedirect();

        $this->assertDatabaseHas('fines', [
            'id' => $fine->id,
            'status' => 'waived',
            'waived_by' => $admin->id,
            'notes' => 'Approved hardship waiver.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'fine.waived',
            'subject_type' => Fine::class,
            'subject_id' => $fine->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.fines.index', ['status' => 'waived']))
            ->assertOk()
            ->assertSee('Waived by '.$admin->name);

        $this->actingAs($member)
            ->get(route('member.fines.index'))
            ->assertOk()
            ->assertSee('Waived by library staff')
            ->assertSee('Approved hardship waiver.');

        $this->post(route('member.fines.pay', $fine))->assertRedirect();
        $this->assertSame(0, Payment::count());
    }

    public function test_admin_cannot_change_an_active_fine_or_a_fine_with_a_pending_payment(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $activeFine = $this->makeFine($member, returned: false);

        $this->actingAs($admin)
            ->post(route('admin.fines.waive', $activeFine), ['reason' => 'Not finalized'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $activeFine->fresh()->status);

        $finalizedFine = $this->makeFine($member);
        Payment::create([
            'user_id' => $member->id,
            'purpose' => Payment::PURPOSE_FINE,
            'payable_type' => $finalizedFine->getMorphClass(),
            'payable_id' => $finalizedFine->id,
            'amount' => $finalizedFine->amount,
            'currency' => 'BDT',
            'status' => 'pending',
            'transaction_id' => Payment::newTransactionId(),
        ]);

        $this->patch(route('admin.fines.update', $finalizedFine), [
            'amount' => '20.00',
            'reason' => 'Reviewed by admin.',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame('45.00', $finalizedFine->fresh()->amount);
    }

    public function test_admin_fines_remain_visible_when_the_member_is_deactivated(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['name' => 'Deactivated Fine Member']);
        $this->makeFine($member);
        $member->delete();

        $this->actingAs($admin)
            ->get(route('admin.fines.index'))
            ->assertOk()
            ->assertSee('Deactivated Fine Member')
            ->assertSee('Deactivated');
    }

    private function makeFine(User $member, bool $returned = true): Fine
    {
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create([
            'book_id' => $book->id,
            'status' => $returned ? 'available' : 'on_loan',
        ]);
        $loan = Loan::create([
            'user_id' => $member->id,
            'book_copy_id' => $copy->id,
            'issued_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->subDays(5)->toDateString(),
            'returned_at' => $returned ? now()->toDateString() : null,
            'status' => $returned ? 'returned' : 'active',
        ]);

        return Fine::create([
            'loan_id' => $loan->id,
            'user_id' => $member->id,
            'days_late' => 5,
            'amount' => 45,
            'status' => 'unpaid',
        ]);
    }
}

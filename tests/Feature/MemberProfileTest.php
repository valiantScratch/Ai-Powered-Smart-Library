<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Member\ProfileController as MemberProfileController;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\LostBook;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use App\Services\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_update_profile_but_cannot_change_student_id(): void
    {
        $member = User::factory()->create([
            'name' => 'Original Name',
            'student_id' => '0010001',
        ]);
        $request = Request::create('/member/profile', 'PUT', [
            'name' => 'Updated Name',
            'email' => $member->email,
            'phone' => '555-0101',
            'student_id' => '0099999',
        ]);
        $request->setUserResolver(fn () => $member);

        app(MemberProfileController::class)->update($request);

        $this->assertSame('Updated Name', $member->fresh()->name);
        $this->assertSame('555-0101', $member->fresh()->phone);
        $this->assertSame('0010001', $member->fresh()->student_id);
    }

    public function test_admin_can_update_member_profile_and_student_id(): void
    {
        $member = User::factory()->create(['student_id' => '0010002']);
        $request = Request::create('/admin/members/'.$member->id.'/profile', 'PUT', [
            'name' => 'Admin Updated Name',
            'email' => $member->email,
            'phone' => '555-0102',
            'student_id' => '0020002',
        ]);

        app(AdminMemberController::class)->update($request, $member);

        $this->assertSame('Admin Updated Name', $member->fresh()->name);
        $this->assertSame('0020002', $member->fresh()->student_id);
    }

    public function test_admin_approval_makes_a_pending_member_eligible_to_log_in(): void
    {
        Notification::fake();
        $member = User::factory()->create(['approved_at' => null]);

        app(AdminMemberController::class)->approve($member, app(Notifier::class));

        $this->assertTrue($member->fresh()->isApproved());
        Notification::assertSentTo($member, WelcomeNotification::class);
    }

    public function test_admin_cannot_assign_a_student_id_already_used_by_another_member(): void
    {
        $member = User::factory()->create(['student_id' => '0010003']);
        $otherMember = User::factory()->create(['student_id' => '0010004']);
        $request = Request::create('/admin/members/'.$member->id.'/profile', 'PUT', [
            'name' => $member->name,
            'email' => $member->email,
            'phone' => $member->phone,
            'student_id' => $otherMember->student_id,
        ]);

        try {
            app(AdminMemberController::class)->update($request, $member);
            $this->fail('A Student ID already assigned to another member must not be accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('student_id', $exception->errors());
        }
    }

    public function test_admin_cannot_assign_a_non_numeric_student_id(): void
    {
        $member = User::factory()->create(['student_id' => '0010005']);
        $request = Request::create('/admin/members/'.$member->id.'/profile', 'PUT', [
            'name' => $member->name,
            'email' => $member->email,
            'phone' => $member->phone,
            'student_id' => 'ID-10005',
        ]);

        try {
            app(AdminMemberController::class)->update($request, $member);
            $this->fail('A non-numeric Student ID must not be accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('student_id', $exception->errors());
        }
    }

    public function test_admin_member_profile_displays_borrowing_history_and_due_details(): void
    {
        $member = User::factory()->create();
        $book = Book::factory()->create(['title' => 'History Test Book']);
        $copy = BookCopy::factory()->create(['book_id' => $book->id]);
        $loan = Loan::create([
            'user_id' => $member->id,
            'book_copy_id' => $copy->id,
            'issued_at' => today()->subDays(14)->toDateString(),
            'due_at' => today()->subDay()->toDateString(),
            'status' => 'active',
        ]);
        $lostBookTitle = Book::factory()->create(['title' => 'Lost History Test Book']);
        $lostCopy = BookCopy::factory()->create([
            'book_id' => $lostBookTitle->id,
            'status' => 'lost',
        ]);
        $lostLoan = Loan::create([
            'user_id' => $member->id,
            'book_copy_id' => $lostCopy->id,
            'issued_at' => today()->subDays(30)->toDateString(),
            'due_at' => today()->subDays(16)->toDateString(),
            'status' => 'lost',
        ]);
        LostBook::create([
            'loan_id' => $lostLoan->id,
            'book_copy_id' => $lostCopy->id,
            'user_id' => $member->id,
            'status' => 'reported',
        ]);
        $this->actingAs(User::factory()->admin()->create());
        $this->withViewErrors([]);

        $view = app(AdminMemberController::class)->show($member);
        $html = $view->render();

        $this->assertSame(1, $view->getData()['overdueLoanCount']);
        $this->assertStringContainsString('History Test Book', $html);
        $this->assertStringContainsString($loan->due_at->format('d M Y'), $html);
        $this->assertStringContainsString('Overdue', $html);
        $this->assertStringContainsString('Lost History Test Book', $html);
        $this->assertStringContainsString('Lost Book Cases', $html);
    }
}

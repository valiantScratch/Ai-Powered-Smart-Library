<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * A smoke test over every screen in the app: each one is requested for the
 * role that owns it and must come back 200.
 *
 * This is deliberately shallow - it asserts nothing about content. Its job
 * is to catch the things that break a whole page silently: a Blade typo, a
 * route renamed on one side only, or a view still reading a variable a
 * controller no longer passes. The move of the navigation into the left
 * sidebar touched every page at once, which is exactly when a test like
 * this earns its keep.
 */
class PageRendersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The AI Settings page fetches OpenRouter's live free-model list on
        // load. Faked here so the suite never touches the network.
        Http::fake();
    }

    private function member(): User
    {
        $tier = MembershipTier::firstOrCreate(
            ['name' => 'Basic'],
            ['max_books' => 2, 'loan_period_days' => 7, 'price' => 0],
        );

        $member = User::factory()->create();
        app(MembershipService::class)->assign($member, $tier);

        return $member;
    }

    public static function memberPages(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'catalog' => ['/catalog'],
            'my books' => ['/member/loans'],
            'my fines' => ['/member/fines'],
            'my reservations' => ['/member/reservations'],
            'lost books' => ['/member/lost-books'],
            'membership' => ['/member/membership'],
            'payments' => ['/payments'],
        ];
    }

    public static function adminPages(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'books' => ['/admin/books'],
            'add book' => ['/admin/books/create'],
            'loans' => ['/admin/loans'],
            'issue a book' => ['/admin/loans/create'],
            'fines' => ['/admin/fines'],
            'lost books' => ['/admin/lost-books'],
            'reservations' => ['/admin/reservations'],
            'members' => ['/admin/memberships'],
            'membership tiers' => ['/admin/membership-tiers'],
            'analytics' => ['/admin/analytics'],
            'audit log' => ['/admin/audit-logs'],
            'ai settings' => ['/admin/ai-settings'],
            'email settings' => ['/admin/mail-settings'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('memberPages')]
    public function test_member_pages_render(string $url): void
    {
        Book::factory()->count(3)->create();

        $this->actingAs($this->member())->get($url)->assertOk();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminPages')]
    public function test_admin_pages_render(string $url): void
    {
        Book::factory()->count(3)->create();
        MembershipTier::firstOrCreate(
            ['name' => 'Basic'],
            ['max_books' => 2, 'loan_period_days' => 7, 'price' => 0],
        );

        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
    }

    public function test_guest_pages_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_a_member_cannot_reach_admin_screens(): void
    {
        $this->actingAs($this->member())->get('/admin/books')->assertForbidden();
    }

    public function test_reputation_page_is_removed(): void
    {
        $this->actingAs($this->member())->get('/member/reputation')->assertNotFound();
    }

    public function test_member_dashboard_no_longer_shows_the_reputation_prompt(): void
    {
        $this->actingAs($this->member())
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('100 reputation points')
            ->assertDontSee('Reading Reputation Score');
    }

    public function test_a_member_cannot_view_another_members_receipt(): void
    {
        $owner = $this->member();
        $payment = $owner->payments()->create([
            'purpose' => 'fine',
            'amount' => 50,
            'currency' => 'BDT',
            'status' => 'pending',
            'transaction_id' => 'SL-TEST-0001',
        ]);

        $this->actingAs($this->member())
            ->get("/payments/{$payment->transaction_id}")
            ->assertForbidden();

        $this->actingAs($owner)
            ->get("/payments/{$payment->transaction_id}")
            ->assertOk();
    }
}

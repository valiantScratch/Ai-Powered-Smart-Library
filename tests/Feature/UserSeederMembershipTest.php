<?php

namespace Tests\Feature;

use App\Models\MembershipTier;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSeederMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_members_without_payment_are_seeded_on_perpetual_basic(): void
    {
        MembershipTier::create(['name' => 'Basic', 'max_books' => 2, 'loan_period_days' => 7, 'price' => 0]);
        MembershipTier::create(['name' => 'Standard', 'max_books' => 5, 'loan_period_days' => 14, 'price' => 200]);
        MembershipTier::create(['name' => 'Premium', 'max_books' => 10, 'loan_period_days' => 30, 'price' => 500]);

        $this->seed(UserSeeder::class);

        $demoMembers = User::whereIn('email', [
            'ayesha@library.test',
            'karim@library.test',
            'nusrat@library.test',
        ])->get();

        $this->assertCount(3, $demoMembers);

        foreach ($demoMembers as $member) {
            $this->assertSame('Basic', $member->activeMembership->tier->name);
            $this->assertNull($member->activeMembership->expires_at);
            $this->assertSame(0, $member->payments()->where('purpose', Payment::PURPOSE_MEMBERSHIP)->where('status', 'success')->count());
        }
    }
}

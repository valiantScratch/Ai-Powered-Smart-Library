<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\MembershipTier;
use App\Models\User;
use Database\Seeders\AssignDefaultMembershipsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignDefaultMembershipsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_assigns_basic_to_unassigned_members_without_changing_membership_history(): void
    {
        $unassignedMember = User::factory()->create();
        $memberWithHistory = User::factory()->create();
        $oldTier = MembershipTier::create([
            'name' => 'Old Plan',
            'max_books' => 3,
            'loan_period_days' => 10,
            'price' => 100,
        ]);
        Membership::create([
            'user_id' => $memberWithHistory->id,
            'membership_tier_id' => $oldTier->id,
            'starts_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->subDay()->toDateString(),
            'status' => 'expired',
        ]);

        $this->seed(AssignDefaultMembershipsSeeder::class);

        $this->assertSame('Basic', $unassignedMember->fresh()->activeMembership->tier->name);
        $this->assertSame('expired', $memberWithHistory->fresh()->activeMembership->status);
        $this->assertSame(0.0, (float) MembershipTier::where('name', 'Basic')->firstOrFail()->price);

        $membershipCount = Membership::count();
        $this->seed(AssignDefaultMembershipsSeeder::class);
        $this->assertSame($membershipCount, Membership::count());
    }
}

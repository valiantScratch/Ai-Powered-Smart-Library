<?php

namespace Database\Seeders;

use App\Models\MembershipTier;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Database\Seeder;

class AssignDefaultMembershipsSeeder extends Seeder
{
    public function run(MembershipService $memberships): void
    {
        $basicTier = MembershipTier::firstOrCreate(
            ['name' => 'Basic'],
            ['max_books' => 2, 'loan_period_days' => 7, 'price' => 0]
        );

        User::query()
            ->where('role', 'member')
            ->whereDoesntHave('memberships')
            ->orderBy('id')
            ->get()
            ->each(fn (User $user) => $memberships->assign($user, $basicTier));
    }
}

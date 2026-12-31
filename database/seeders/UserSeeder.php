<?php

namespace Database\Seeders;

use App\Models\MembershipTier;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Database\Seeder;

/**
 * Seeds one librarian/admin account and a handful of demo members, each
 * given an active membership so the borrowing flow can be exercised
 * immediately after a fresh `migrate:fresh --seed`.
 */
class UserSeeder extends Seeder
{
    public function run(MembershipService $memberships): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Head Librarian',
            'email' => 'admin@library.test',
        ]);

        $basic = MembershipTier::where('name', 'Basic')->firstOrFail();

        $demoMembers = [
            ['name' => 'Ayesha Rahman', 'email' => 'ayesha@library.test'],
            ['name' => 'Karim Uddin', 'email' => 'karim@library.test'],
            ['name' => 'Nusrat Jahan', 'email' => 'nusrat@library.test'],
        ];

        foreach ($demoMembers as $data) {
            $member = User::factory()->create([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            $memberships->assign($member, $basic);
        }

        // These additional demo members are assigned Basic by
        // AssignDefaultMembershipsSeeder, just like public registrations.
        User::factory()->count(5)->create();

        $this->command?->info("Seeded admin login: {$admin->email} / password: password");
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Order matters: tiers before users
     * (memberships reference tiers), users before books, and both before
     * DemoActivitySeeder (which creates loans/fines/reservations/reviews
     * referencing them).
     *
     * Deliberately does NOT use WithoutModelEvents: DemoActivitySeeder
     * relies on the Loan/Fine/LostBook/Reservation Observers firing
     * (see app/Observers/) to populate the audit_logs table with
     * believable demo history.
     */
    public function run(): void
    {
        $this->call([
            MembershipTierSeeder::class,
            UserSeeder::class,
            AssignDefaultMembershipsSeeder::class,
            BookSeeder::class,
            DemoActivitySeeder::class,
            AdditionalBooksSeeder::class,
            MissingBookCoversSeeder::class,
        ]);
    }
}

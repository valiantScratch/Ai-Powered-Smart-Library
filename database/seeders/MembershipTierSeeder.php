<?php

namespace Database\Seeders;

use App\Models\MembershipTier;
use Illuminate\Database\Seeder;

/** Seeds the three membership tiers straight from the business rules spec. */
class MembershipTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            ['name' => 'Basic', 'max_books' => 2, 'loan_period_days' => 7, 'price' => 0],
            ['name' => 'Standard', 'max_books' => 5, 'loan_period_days' => 14, 'price' => 200],
            ['name' => 'Premium', 'max_books' => 10, 'loan_period_days' => 30, 'price' => 500],
        ];

        foreach ($tiers as $tier) {
            MembershipTier::updateOrCreate(['name' => $tier['name']], $tier);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Loyalty\LoyaltyRule;
use App\Models\Loyalty\MembershipTier;
use Illuminate\Database\Seeder;

class LoyaltySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Regular', 'minimum_points' => 0, 'points_multiplier' => 1.00, 'benefits' => 'Standard membership benefits.'],
            ['name' => 'Silver', 'minimum_points' => 500, 'points_multiplier' => 1.10, 'benefits' => 'Eligible silver-tier promotions.'],
            ['name' => 'Gold', 'minimum_points' => 1500, 'points_multiplier' => 1.25, 'benefits' => 'Eligible gold-tier promotions.'],
        ] as $tier) {
            MembershipTier::firstOrCreate(['name' => $tier['name']], $tier);
        }

        LoyaltyRule::firstOrCreate(['name' => 'Default physical-store purchase rule'], ['spend_amount' => 100, 'points_awarded' => 1, 'starts_at' => now()]);
    }
}

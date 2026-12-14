<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME10'],
            ['type' => 'fixed', 'value' => 10, 'min_total' => 0, 'expires_at' => null, 'is_active' => true],
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'SAVE20'],
            ['type' => 'percent', 'value' => 20, 'min_total' => 50, 'expires_at' => null, 'is_active' => true],
        );
    }
}

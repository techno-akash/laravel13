<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE####')),
            'type' => 'fixed',
            'value' => fake()->randomFloat(2, 1, 50),
            'min_total' => 0,
            'expires_at' => now()->addMonth(),
            'is_active' => true,
        ];
    }
}

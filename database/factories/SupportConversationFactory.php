<?php

namespace Database\Factories;

use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportConversation>
 */
class SupportConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_id' => null,
            'guest_name' => null,
            'guest_email' => null,
            'topic' => fake()->randomElement(array_keys(SupportConversation::TOPICS)),
            'status' => SupportConversation::STATUS_OPEN,
            'last_message_at' => now(),
            'closed_at' => null,
        ];
    }

    public function guest(): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
            'guest_name' => fake()->name(),
            'guest_email' => fake()->safeEmail(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'status' => SupportConversation::STATUS_CLOSED,
            'closed_at' => now(),
        ]);
    }
}

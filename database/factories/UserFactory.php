<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => null,
            'email' => null,
            'is_guest' => true,
            'last_active_at' => now(),
        ];
    }

    public function google(): static
    {
        return $this->state(fn () => [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'google_id' => (string) fake()->unique()->numberBetween(10 ** 15, 10 ** 16),
            'is_guest' => false,
        ]);
    }
}

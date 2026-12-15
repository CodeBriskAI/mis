<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('03#########'),
            'designation' => fake()->randomElement(['Developer', 'Designer', 'QA Engineer', 'Project Manager']),
            'joined_on' => now()->subMonths(6)->startOfMonth(),
            'salary' => 100000,
            'increment_every_months' => 12,
            'increment_type' => 'percent',
            'increment_value' => 10,
            'annual_leave_days' => 14,
        ];
    }
}

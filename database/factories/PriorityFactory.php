<?php

namespace Database\Factories;

use App\Models\Priority;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Priority>
 */
class PriorityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'priority' => fake()->randomElement([Priority::LOW, Priority::MEDIUM, Priority::HIGH, Priority::URGENT]),
        ];
    }
}

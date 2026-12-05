<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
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
            'name' => ucwords(fake()->words(3, true)),
            'description' => fake()->sentence(12),
            'duration' => fake()->numberBetween(1, 24),
            'fee' => fake()->randomFloat(2, 100, 5000),
            'difficulty' => fake()->randomElement(['Easy', 'Medium', 'Hard']),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the course is not currently active.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}

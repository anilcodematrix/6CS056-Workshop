<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('98########'),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'date_of_birth' => fake()->dateTimeBetween('-40 years', '-17 years')->format('Y-m-d'),
        ];
    }

    /**
     * Indicate that the student has not provided a date of birth.
     */
    public function withoutDateOfBirth(): static
    {
        return $this->state(fn (array $attributes) => [
            'date_of_birth' => null,
        ]);
    }
}

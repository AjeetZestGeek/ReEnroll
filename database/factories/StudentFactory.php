<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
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
            'user_id' => User::factory(),
            'admission_number' => fake()->unique()->bothify('RN-####'),
            'phone' => fake()->phoneNumber(),
            'date_of_birth' => fake()->date(),
            'program' => fake()->words(2, true),
            'department' => fake()->word(),
        ];
    }
}

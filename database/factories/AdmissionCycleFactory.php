<?php

namespace Database\Factories;

use App\Models\AdmissionCycle;
use App\Models\AcademicSession;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdmissionCycle>
 */
class AdmissionCycleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('-1 year', '+1 year');

        return [
            'academic_session_id' => AcademicSession::factory(),
            'semester_id' => Semester::factory(),
            'application_starts_at' => $startsAt,
            'application_ends_at' => fake()->dateTimeBetween($startsAt, '+2 years'),
            'allows_backlog' => true,
            'maximum_missed_cycles' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\AdmissionCycle;
use App\Models\ReadmissionApplication;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReadmissionApplication>
 */
class ReadmissionApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'admission_cycle_id' => AdmissionCycle::factory(),
            'category' => ReadmissionApplication::CATEGORY_REGULAR,
            'status' => ReadmissionApplication::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_remarks' => null,
        ];
    }
}

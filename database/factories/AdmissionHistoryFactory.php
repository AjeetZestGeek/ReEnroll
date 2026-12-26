<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\AdmissionHistory;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdmissionHistory>
 */
class AdmissionHistoryFactory extends Factory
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
            'academic_session_id' => AcademicSession::factory(),
            'semester_id' => Semester::factory(),
            'admission_cycle_id' => null,
            'readmission_application_id' => null,
            'recorded_by' => null,
            'category' => AdmissionHistory::CATEGORY_INITIAL,
            'completed_at' => null,
        ];
    }
}

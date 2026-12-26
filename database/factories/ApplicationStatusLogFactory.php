<?php

namespace Database\Factories;

use App\Models\ApplicationStatusLog;
use App\Models\ReadmissionApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationStatusLog>
 */
class ApplicationStatusLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'readmission_application_id' => ReadmissionApplication::factory(),
            'changed_by' => User::factory(),
            'from_status' => null,
            'to_status' => ReadmissionApplication::STATUS_SUBMITTED,
            'remarks' => null,
        ];
    }
}

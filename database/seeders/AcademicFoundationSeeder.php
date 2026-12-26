<?php

namespace Database\Seeders;

use App\Models\Semester;
use Illuminate\Database\Seeder;

class AcademicFoundationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 8) as $sequence) {
            Semester::firstOrCreate(
                ['sequence' => $sequence],
                ['name' => "Semester {$sequence}"],
            );
        }
    }
}

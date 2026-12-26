<?php

namespace App\Services;

use App\Models\Semester;

final readonly class EligibilityDecision
{
    public function __construct(
        public bool $eligible,
        public ?string $category,
        public string $message,
        public ?Semester $requiredSemester = null,
        public int $missedCycles = 0,
    ) {}
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_session_id',
    'semester_id',
    'application_starts_at',
    'application_ends_at',
    'allows_backlog',
    'maximum_missed_cycles',
])]
class AdmissionCycle extends Model
{
    /** @use HasFactory<\Database\Factories\AdmissionCycleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'application_starts_at' => 'datetime',
            'application_ends_at' => 'datetime',
            'allows_backlog' => 'boolean',
            'maximum_missed_cycles' => 'integer',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function admissionHistories(): HasMany
    {
        return $this->hasMany(AdmissionHistory::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ReadmissionApplication::class);
    }

    public function isOpen(): bool
    {
        $currentTime = now();

        return $currentTime->greaterThanOrEqualTo($this->application_starts_at)
            && $currentTime->lessThanOrEqualTo($this->application_ends_at);
    }
}

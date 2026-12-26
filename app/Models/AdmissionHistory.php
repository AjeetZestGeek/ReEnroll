<?php

namespace App\Models;

use Database\Factories\AdmissionHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'academic_session_id',
    'semester_id',
    'admission_cycle_id',
    'readmission_application_id',
    'recorded_by',
    'category',
    'completed_at',
])]
class AdmissionHistory extends Model
{
    public const CATEGORY_INITIAL = 'initial';

    public const CATEGORY_REGULAR = 'regular';

    public const CATEGORY_BACKLOG = 'backlog_ex_regular';

    /** @use HasFactory<AdmissionHistoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function admissionCycle(): BelongsTo
    {
        return $this->belongsTo(AdmissionCycle::class);
    }

    public function readmissionApplication(): BelongsTo
    {
        return $this->belongsTo(ReadmissionApplication::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

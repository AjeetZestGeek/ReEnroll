<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'admission_number',
    'phone',
    'date_of_birth',
    'program',
    'department',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admissionHistories(): HasMany
    {
        return $this->hasMany(AdmissionHistory::class);
    }

    public function latestAdmissionHistory(): HasOne
    {
        return $this->hasOne(AdmissionHistory::class)->latestOfMany();
    }

    public function readmissionApplications(): HasMany
    {
        return $this->hasMany(ReadmissionApplication::class);
    }
}

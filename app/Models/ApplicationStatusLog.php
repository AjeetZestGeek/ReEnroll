<?php

namespace App\Models;

use Database\Factories\ApplicationStatusLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'readmission_application_id',
    'changed_by',
    'from_status',
    'to_status',
    'remarks',
])]
class ApplicationStatusLog extends Model
{
    public const UPDATED_AT = null;

    /** @use HasFactory<ApplicationStatusLogFactory> */
    use HasFactory;

    public function readmissionApplication(): BelongsTo
    {
        return $this->belongsTo(ReadmissionApplication::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

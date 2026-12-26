<?php

namespace App\Http\Requests;

use App\Models\AdmissionCycle;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveAdmissionCycleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'allows_backlog' => $this->boolean('allows_backlog'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'application_starts_at' => ['required', 'date'],
            'application_ends_at' => [
                'required',
                'date',
                'after:application_starts_at',
            ],
            'allows_backlog' => ['required', 'boolean'],
            'maximum_missed_cycles' => ['nullable', 'integer', 'min:0'],
            'academic_session_id' => [
                'required',
                'integer',
                'exists:academic_sessions,id',
                Rule::unique(AdmissionCycle::class, 'academic_session_id')
                    ->where(fn ($query) => $query->where(
                        'semester_id',
                        $this->integer('semester_id'),
                    ))
                    ->ignore($this->route('admissionCycle')),
            ],
        ];
    }
}

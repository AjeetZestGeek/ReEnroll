<?php

namespace App\Http\Requests\Admin;

use App\Models\ReadmissionApplication;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterReadmissionApplicationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN) ?? false;
    }

    /**
     * @return array<string, list<ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'academic_session_id' => ['nullable', 'integer', 'exists:academic_sessions,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'category' => [
                'nullable',
                Rule::in([
                    ReadmissionApplication::CATEGORY_REGULAR,
                    ReadmissionApplication::CATEGORY_BACKLOG,
                ]),
            ],
            'status' => [
                'nullable',
                Rule::in([
                    ReadmissionApplication::STATUS_SUBMITTED,
                    ReadmissionApplication::STATUS_APPROVED,
                    ReadmissionApplication::STATUS_REJECTED,
                ]),
            ],
        ];
    }
}

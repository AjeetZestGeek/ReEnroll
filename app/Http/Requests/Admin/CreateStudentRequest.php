<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStudentRequest extends FormRequest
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
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', User::ROLE_STUDENT),
                Rule::unique('students', 'user_id'),
            ],
            'admission_number' => ['required', 'string', 'max:50', 'unique:students,admission_number'],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'program' => ['required', 'string', 'max:150'],
            'department' => ['required', 'string', 'max:150'],
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'completed_at' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}

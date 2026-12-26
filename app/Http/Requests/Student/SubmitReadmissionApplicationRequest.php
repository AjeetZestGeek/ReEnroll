<?php

namespace App\Http\Requests\Student;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitReadmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_STUDENT) ?? false;
    }

    /**
     * @return array<string, list<ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'admission_cycle_id' => ['required', 'exists:admission_cycles,id'],
        ];
    }
}

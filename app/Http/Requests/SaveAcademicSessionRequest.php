<?php

namespace App\Http\Requests;

use App\Models\AcademicSession;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveAcademicSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(AcademicSession::class, 'name')
                    ->ignore($this->route('academicSession')),
            ],
            'starts_on' => [
                'required',
                'date',
                Rule::unique(AcademicSession::class, 'starts_on')
                    ->ignore($this->route('academicSession')),
            ],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ];
    }
}

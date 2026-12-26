<?php

namespace App\Http\Requests;

use App\Models\Semester;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveSemesterRequest extends FormRequest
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
                Rule::unique(Semester::class, 'name')
                    ->ignore($this->route('semester')),
            ],
            'sequence' => [
                'required',
                'integer',
                'min:1',
                Rule::unique(Semester::class, 'sequence')
                    ->ignore($this->route('semester')),
            ],
        ];
    }
}

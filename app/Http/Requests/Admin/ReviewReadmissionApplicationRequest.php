<?php

namespace App\Http\Requests\Admin;

use App\Models\ReadmissionApplication;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewReadmissionApplicationRequest extends FormRequest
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
            'status' => [
                'required',
                Rule::in([
                    ReadmissionApplication::STATUS_APPROVED,
                    ReadmissionApplication::STATUS_REJECTED,
                ]),
            ],
            'remarks' => [
                Rule::requiredIf($this->input('status') === ReadmissionApplication::STATUS_REJECTED),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}

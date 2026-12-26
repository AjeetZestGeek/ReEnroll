<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteAdmissionHistoryRequest extends FormRequest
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
            'completed_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}

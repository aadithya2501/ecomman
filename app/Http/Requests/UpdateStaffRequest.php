<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateStaffRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(array_keys(config('kada_permissions.roles')))],
            'is_active' => ['required', 'boolean'],
        ];
    }
}

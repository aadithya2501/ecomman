<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreStaffRequest extends FormRequest
{
    public function rules(): array
    {
        $isNewAccount = fn () => ! User::whereRaw('lower(email) = ?', [strtolower((string) $this->input('email'))])->exists();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => [Rule::requiredIf($isNewAccount), 'nullable', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in(array_keys(config('kada_permissions.roles')))],
        ];
    }
}

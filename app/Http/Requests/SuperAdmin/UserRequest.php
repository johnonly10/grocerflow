<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Used for both creating and updating a user. */
class UserRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'mobile_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'roletype' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'employee_number' => ['nullable', 'required_with:job_title,hire_date', 'string', 'max:50', Rule::unique('employee_profiles')->ignore($user?->id, 'user_id')],
            'job_title' => ['nullable', 'required_with:employee_number', 'string', 'max:120'],
            'hire_date' => ['nullable', 'required_with:employee_number', 'date_format:Y-m-d', 'after:1950-01-01'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }
}

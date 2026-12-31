<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validates new member self-registration. New accounts are always created
 * with role='member' (see AuthController::register) - there is no public
 * way to sign up as an admin, keeping that role admin-assigned only.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone (guest) may attempt to register
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'student_id' => ['required', 'string', 'max:50', 'regex:/^[0-9]+$/', 'unique:users,student_id'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}

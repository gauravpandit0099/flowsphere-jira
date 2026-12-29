<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/* validate registration request */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'timezone' => ['nullable', 'string', 'timezone'],
            'terms' => ['accepted'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists.',
            'password.confirmed' => 'Passwords do not match.',
            'terms.accepted' => 'You must agree to the Terms & Privacy Policy.',
        ];
    }
}

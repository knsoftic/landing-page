<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->string('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/\A[0-9+()\-\s]{7,}\z/'],
            'password' => ['required', 'string', Password::min(8), 'max:72'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Enter your name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a complete email address, for example name@example.com.',
            'email.unique' => 'This email already has an account. Log in instead.',
            'phone.regex' => 'Enter a phone number with at least 7 digits.',
            'password.required' => 'Choose a password.',
            'password.min' => 'Use at least 8 characters.',
        ];
    }
}

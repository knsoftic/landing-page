<?php

namespace App\Http\Requests;

use App\Rules\FreeSubdomain;
use App\Support\SubdomainName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StoreSubdomainRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['subdomain' => SubdomainName::normalize($this->string('subdomain'))]);

        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->string('email')))]);
        }
    }

    /** Visitors create their account with the first request; people who are logged in do not. */
    public function rules(): array
    {
        $rules = [
            'subdomain' => ['bail', 'required', 'string', new FreeSubdomain],
            'purpose' => ['required', 'string', 'max:500'],
        ];

        if ($this->user()) {
            return $rules;
        }

        return $rules + [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/\A[0-9+()\-\s]{7,}\z/'],
            'password' => ['required', 'string', Password::min(8), 'max:72'],
        ];
    }

    public function messages(): array
    {
        return [
            'subdomain.required' => 'Type the name you want.',
            'purpose.required' => 'Tell us what the website is for.',
            'name.required' => 'Enter your name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a complete email address, for example name@example.com.',
            'email.unique' => 'This email already has an account. Log in first, then send the request.',
            'phone.regex' => 'Enter a phone number with at least 7 digits.',
            'password.required' => 'Choose a password.',
            'password.min' => 'Use at least 8 characters.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->user()?->subdomainRequests()->pending()->exists()) {
                    $validator->errors()->add('subdomain', 'You already have a request waiting for review.');
                }
            },
        ];
    }
}

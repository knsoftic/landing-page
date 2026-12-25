<?php

namespace App\Http\Requests;

use App\Rules\FreeSubdomain;
use App\Support\SubdomainName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSubdomainRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['subdomain' => SubdomainName::normalize($this->input('subdomain'))]);
    }

    public function rules(): array
    {
        return [
            'subdomain' => ['bail', 'required', 'string', new FreeSubdomain],
            'purpose' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'subdomain.required' => 'Type the name you want.',
            'purpose.required' => 'Tell us what the website is for.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->user()->subdomainRequests()->open()->exists()) {
                    $validator->errors()->add('subdomain', 'You already have an open order. Finish that one first.');
                }
            },
        ];
    }
}

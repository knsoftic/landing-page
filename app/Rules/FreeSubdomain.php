<?php

namespace App\Rules;

use App\Support\SubdomainName;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FreeSubdomain implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($problem = SubdomainName::problem((string) $value)) {
            $fail($problem);
        }
    }
}

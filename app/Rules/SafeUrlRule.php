<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeUrlRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail('The :attribute must be a valid URL or internal path.');

            return;
        }

        $trimmed = trim($value);

        if (str_starts_with($trimmed, '/')) {
            return;
        }

        if (! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            $fail('The :attribute must be an internal path or a valid HTTP(S) URL.');

            return;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true)) {
            $fail('The :attribute must use the http or https scheme.');
        }
    }
}

<?php

namespace App\Rules;

use App\Helpers\SlugHelper;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidSlugRule implements ValidationRule
{
    public function __construct(
        private readonly bool $allowHome = true,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail('The :attribute must be a valid URL slug.');

            return;
        }

        $normalized = SlugHelper::normalize($value);

        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $normalized)) {
            $fail('The :attribute may only contain lowercase letters, numbers, and single hyphens.');

            return;
        }

        if (! $this->allowHome && $normalized === 'home') {
            $fail('The :attribute cannot be set to home.');

            return;
        }

        if (SlugHelper::isReserved($normalized)) {
            $fail('The :attribute uses a reserved system path.');
        }
    }
}

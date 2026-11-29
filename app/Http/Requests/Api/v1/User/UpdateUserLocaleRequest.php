<?php

namespace App\Http\Requests\Api\v1\User;

use App\Concerns\ProfileValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserLocaleRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'locale' => ['present', 'nullable', ...array_slice($this->localeRules(), 2)],
        ];
    }
}

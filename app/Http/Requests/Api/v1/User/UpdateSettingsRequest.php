<?php

namespace App\Http\Requests\Api\v1\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'timezone' => ['sometimes', 'string', 'timezone:all'],
            'currency' => ['sometimes', 'string', Rule::in(['USD', 'EUR', 'GBP', 'IDR', 'SGD', 'JPY', 'AUD'])],
            'company_name' => ['sometimes', 'string', 'max:255'],
        ];
    }
}

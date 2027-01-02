<?php

namespace App\Http\Requests\Settings\CompanyProfile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'country' => ['nullable', 'string', 'size:2'], // ISO 3166-1 alpha-2
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'currency' => ['nullable', 'string', 'size:3'], // ISO 4217
            'currency_symbol_position' => ['nullable', 'string', Rule::in(['before', 'after', 'before_with_space', 'after_with_space'])],
            'decimal_precision' => ['nullable', 'integer', Rule::in([0, 2, 3])],
            'number_separator' => ['nullable', 'string', Rule::in(['1.000,00', '1,000.00', '1 000,00'])],
            'measurement_system' => ['nullable', 'string', Rule::in(['metric', 'imperial'])],
            'date_format' => ['nullable', 'string', Rule::in(['DD/MM/YYYY', 'YYYY-MM-DD', 'DD MMM YYYY', 'MM/DD/YYYY'])],
            'time_format' => ['nullable', 'string', Rule::in(['12h', '24h'])],
            'first_day_of_week' => ['nullable', 'string', Rule::in(['monday', 'sunday', 'saturday'])],
            'phone_country_code' => ['nullable', 'string', 'max:10'],
        ];
    }
}

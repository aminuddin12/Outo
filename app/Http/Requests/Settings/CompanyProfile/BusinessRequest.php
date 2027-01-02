<?php

namespace App\Http\Requests\Settings\CompanyProfile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'industry' => ['nullable', 'string', 'max:100'],
            'company_size' => ['nullable', 'string', Rule::in(['1', '2-10', '11-50', '51-200', '201-500', '501-1000', '1000+'])],
            'business_model' => ['nullable', 'string'], // Could be multi-select json but database has it as string currently
            'products_services' => ['nullable', 'json'],
            'target_market' => ['nullable', 'string', Rule::in(['local', 'regional', 'national', 'global'])],
            'fiscal_year_start' => ['nullable', 'string', Rule::in(['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'])],
            'brand_positioning' => ['nullable', 'string', 'max:500'],
            'business_keywords' => ['nullable', 'json'],
            'service_coverage' => ['nullable', 'string', 'max:255'],
            'parent_company' => ['nullable', 'string', 'max:180'],
            'operating_hours' => ['nullable', 'json'],
        ];
    }
}

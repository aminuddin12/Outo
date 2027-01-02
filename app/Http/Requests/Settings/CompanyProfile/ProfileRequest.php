<?php

namespace App\Http\Requests\Settings\CompanyProfile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('website'))) {
            $this->merge(['website' => Str::lower(trim($this->input('website')))]);
        }
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:120'],
            'short_display_name' => ['nullable', 'string', 'max:60'],
            'legal_name' => ['nullable', 'string', 'max:180'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'website' => ['nullable', 'url', 'max:255'],
            'founded_year' => ['nullable', 'integer', 'between:1800,' . date('Y')],
            'short_summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'organization_type_schemaorg' => [
                'nullable',
                'string',
                Rule::in(['Organization', 'Corporation', 'LocalBusiness', 'EducationalOrganization', 'NGO', 'NewsMediaOrganization']),
            ],
            'status' => [
                'nullable',
                'string',
                Rule::in(['active', 'pre-launch', 'rebranding', 'archived']),
            ],
        ];
    }
}

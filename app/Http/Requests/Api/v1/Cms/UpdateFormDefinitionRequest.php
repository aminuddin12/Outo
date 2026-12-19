<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFormDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cms.forms.manage');
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:160', Rule::unique('cms_form_definitions', 'slug')->ignore($this->route('form')->getKey())],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'published', 'archived'])],
            'consent_wording' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'consent_version' => ['sometimes', 'nullable', 'string', 'max:40'],
            'spam_policy' => ['sometimes', 'string', Rule::in(['none', 'honeypot', 'rate_limit', 'captcha'])],
            'retention_period' => ['sometimes', 'string', Rule::in(['30_days', '2_months', '6_months', '1_year'])],
            'pii_fields' => ['sometimes', 'array'],
            'pii_fields.*' => ['string', 'max:100'],
            'searchable_fields' => ['sometimes', 'array'],
            'searchable_fields.*' => ['string', 'max:100'],
        ];
    }
}

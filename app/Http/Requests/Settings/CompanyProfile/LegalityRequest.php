<?php

namespace App\Http\Requests\Settings\CompanyProfile;

use Illuminate\Foundation\Http\FormRequest;

class LegalityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'legal_entity_type' => ['nullable', 'string', 'max:100'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'tax_status_pkp' => ['nullable', 'string', 'max:100'],
            'tax_pkp_date' => ['nullable', 'date'],
            'deed_number' => ['nullable', 'string', 'max:100'],
            'deed_date' => ['nullable', 'date'],
            'authorized_representative' => ['nullable', 'string', 'max:180'],
            'representative_title' => ['nullable', 'string', 'max:100'],
            'legal_address' => ['nullable', 'string', 'max:500'],
            'legal_address_same_as_office' => ['nullable', 'boolean'],
            'license_code' => ['nullable', 'string', 'max:100'],
            'license_expiry' => ['nullable', 'date'],
            'privacy_policy_page_id' => ['nullable', 'integer', 'exists:cms_entries,id'],
            'terms_page_id' => ['nullable', 'integer', 'exists:cms_entries,id'],
            'cookie_policy_page_id' => ['nullable', 'integer', 'exists:cms_entries,id'],
        ];
    }
}

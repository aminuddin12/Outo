<?php

namespace App\Http\Requests\Settings\CompanyProfile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubdomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $reservedSubdomains = [
            'www', 'admin', 'api', 'cp', 'mail', 'app', 'cdn', 'static',
            'auth', 'login', 'root', 'staging', 'dev', 'billing', 'support'
        ];

        return [
            'primary_subdomain' => [
                'nullable',
                'string',
                'min:3',
                'max:63',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('company_profiles', 'primary_subdomain')->ignore($this->user()->companyProfile->id ?? null),
                Rule::notIn($reservedSubdomains),
            ],
            'custom_domain' => ['nullable', 'string', 'max:255', 'regex:/^(?!:\/\/)([a-zA-Z0-9-_]+\.)*[a-zA-Z0-9][a-zA-Z0-9-_]+\.[a-zA-Z]{2,11}?$/'],
            'force_https' => ['nullable', 'boolean'],
            'www_redirect' => ['nullable', 'string', Rule::in(['none', 'www-to-non', 'non-to-www'])],
            'canonical_base_url' => ['nullable', 'string', 'max:255'],
            'alias_redirects_301' => ['nullable', 'json'],
            'subdomain_access_status' => ['nullable', 'string', Rule::in(['active', 'maintenance'])],
        ];
    }
}

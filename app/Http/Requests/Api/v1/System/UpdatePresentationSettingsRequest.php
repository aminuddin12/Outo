<?php

namespace App\Http\Requests\Api\v1\System;

use App\Services\Cms\PresentationSchemaRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePresentationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cms.presentation.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'profile_key' => ['sometimes', 'string', 'max:100', Rule::unique('cms_presentation_profiles', 'profile_key')->ignore($this->route('presentationProfile'))],
            'name' => ['sometimes', 'string', 'max:255'],
            'scope' => ['sometimes', 'string', Rule::in(PresentationSchemaRegistry::getAllowedScopes())],
            'default_values' => ['sometimes', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'change_note' => ['sometimes', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'profile_key.unique' => 'Profile key already exists.',
            'scope.in' => 'Invalid presentation scope.',
        ];
    }
}

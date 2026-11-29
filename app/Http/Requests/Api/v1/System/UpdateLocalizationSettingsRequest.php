<?php

namespace App\Http\Requests\Api\v1\System;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocalizationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('system.settings') || $user->hasRole('admin'));
    }

    public function rules(): array
    {
        return [
            'default_locale' => ['sometimes', 'string', 'max:16'],
            'fallback_locale' => ['sometimes', 'string', 'max:16'],
            'supported_locales' => ['sometimes', 'array', 'min:1'],
            'supported_locales.*' => ['required', 'string', 'max:16'],
            'ui_localization_enabled' => ['sometimes', 'boolean'],
            'content_localization_enabled' => ['sometimes', 'boolean'],
            'localized_routes_enabled' => ['sometimes', 'boolean'],
            'hide_default_locale_in_url' => ['sometimes', 'boolean'],
            'auto_detect_locale' => ['sometimes', 'boolean'],
            'auto_redirect_localized_route' => ['sometimes', 'boolean'],
            'country_locale_map' => ['sometimes', 'array'],
            'country_locale_map.*' => ['required', 'string', 'max:16'],
        ];
    }
}

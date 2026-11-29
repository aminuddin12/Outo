<?php

namespace App\Http\Resources;

use App\Settings\LocalizationSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LocalizationSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $settings = $this->resource;
        assert($settings instanceof LocalizationSettings);

        return [
            'default_locale' => $settings->default_locale,
            'fallback_locale' => $settings->fallback_locale,
            'supported_locales' => $settings->supported_locales,
            'ui_localization_enabled' => $settings->ui_localization_enabled,
            'content_localization_enabled' => $settings->content_localization_enabled,
            'localized_routes_enabled' => $settings->localized_routes_enabled,
            'hide_default_locale_in_url' => $settings->hide_default_locale_in_url,
            'auto_detect_locale' => $settings->auto_detect_locale,
            'auto_redirect_localized_route' => $settings->auto_redirect_localized_route,
            'country_locale_map' => $settings->country_locale_map,
        ];
    }
}

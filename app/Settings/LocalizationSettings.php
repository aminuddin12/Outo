<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class LocalizationSettings extends Settings
{
    public string $default_locale;

    public string $fallback_locale;

    public array $supported_locales;

    public bool $ui_localization_enabled;

    public bool $content_localization_enabled;

    public bool $localized_routes_enabled;

    public bool $hide_default_locale_in_url;

    public bool $auto_detect_locale;

    public bool $auto_redirect_localized_route;

    public array $country_locale_map;

    public static function group(): string
    {
        return 'localization';
    }
}

<?php

namespace App\Http\Requests\Settings\Appearance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegionalThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $colourThemes = [
            'default', 'pastel', 'christmas', 'idul-fitri', 'ramadan', 'lunar-new-year',
            'independence-day', 'spring-sakura', 'autumn', 'ocean', 'corporate-slate', 'high-contrast',
        ];

        return [
            'enable_regional_themes' => ['nullable', 'boolean'],
            'theme_resolution_priority' => ['nullable', 'array', 'max:4'],
            'theme_resolution_priority.*' => ['nullable', 'string', Rule::in(['manual-user', 'seasonal-schedule', 'regional-country', 'global-default'])],
            'visitor_region_detection_source' => ['nullable', 'array', 'max:4'],
            'visitor_region_detection_source.*' => ['nullable', 'string', Rule::in(['geoip', 'url-locale-prefix', 'country-locale-map', 'browser-timezone'])],
            'fallback_when_region_unmatched' => ['nullable', 'string', Rule::in(['global-default-theme', 'active-seasonal-schedule'])],
            'regional_theme_rules' => ['nullable', 'array'],
            'regional_theme_rules.*.rule_name' => ['required_with:regional_theme_rules', 'string', 'max:100'],
            'regional_theme_rules.*.target_scope_type' => ['required_with:regional_theme_rules', 'string', Rule::in(['country', 'region-group', 'locale'])],
            'regional_theme_rules.*.target_values' => ['nullable', 'array'],
            'regional_theme_rules.*.target_values.*' => ['nullable', 'string', 'max:64'],
            'regional_theme_rules.*.assigned_colour_theme' => ['nullable', 'string', Rule::in($colourThemes)],
            'regional_theme_rules.*.base_scheme_behavior' => ['nullable', 'string', Rule::in(['inherit-global', 'force-light', 'force-dark', 'respect-system'])],
            'regional_theme_rules.*.start_at' => ['nullable', 'date'],
            'regional_theme_rules.*.end_at' => ['nullable', 'date', 'after_or_equal:regional_theme_rules.*.start_at'],
            'regional_theme_rules.*.repeat_yearly' => ['nullable', 'boolean'],
            'regional_theme_rules.*.accent_override' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})$|^(oklch|oklab|rgb|hsl)\([^)]{1,80}\)$/'],
            'regional_theme_rules.*.priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'regional_theme_rules.*.status' => ['nullable', 'string', Rule::in(['active', 'paused'])],
        ];
    }
}

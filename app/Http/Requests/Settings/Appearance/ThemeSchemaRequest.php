<?php

namespace App\Http\Requests\Settings\Appearance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ThemeSchemaRequest extends FormRequest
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

        $schemes = ['inherit', 'light', 'dark', 'system'];

        return [
            'default_base_color_scheme' => ['nullable', 'string', Rule::in(['light', 'dark', 'system'])],
            'allow_user_scheme_override' => ['nullable', 'boolean'],
            'public_surface_scheme' => ['nullable', 'string', Rule::in($schemes)],
            'workspace_surface_scheme' => ['nullable', 'string', Rule::in($schemes)],
            'auth_surface_scheme' => ['nullable', 'string', Rule::in($schemes)],
            'dashboard_surface_scheme' => ['nullable', 'string', Rule::in($schemes)],
            'default_colour_theme' => ['nullable', 'string', Rule::in($colourThemes)],
            'allow_user_colour_theme_switcher' => ['nullable', 'boolean'],
            'combination_mode' => ['nullable', 'string', Rule::in(['support-both', 'lock-light', 'lock-dark'])],
            'seasonal_schedules' => ['nullable', 'array'],
            'seasonal_schedules.*.theme' => ['required_with:seasonal_schedules', 'string', Rule::in($colourThemes)],
            'seasonal_schedules.*.start_at' => ['required_with:seasonal_schedules', 'date'],
            'seasonal_schedules.*.end_at' => ['required_with:seasonal_schedules', 'date', 'after_or_equal:seasonal_schedules.*.start_at'],
            'seasonal_schedules.*.target_area' => ['nullable', 'string', Rule::in(['all-pages', 'public-only', 'auth-public'])],
            'seasonal_schedules.*.status' => ['nullable', 'boolean'],
            'seasonal_schedules.*.priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'seasonal_schedules.*.fallback_theme' => ['nullable', 'string', Rule::in($colourThemes)],
            'seasonal_subtle_decorations' => ['nullable', 'boolean'],
            'color_tokens' => ['nullable', 'array'],
            'color_tokens.*' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})$|^(oklch|oklab|rgb|hsl)\([^)]{1,80}\)$/'],
        ];
    }
}

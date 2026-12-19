<?php

namespace App\Http\Requests\Api\v1\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicTelemetryRequest extends FormRequest
{
    public const ALLOWED_EVENT_TYPES = [
        'page_view',
        'scroll',
        'click',
        'search',
        'navigation',
        'refresh',
        'inspect_element',
        'console_input',
        'location_granted',
        'location_denied',
        'user_activity',
        'auth_login',
        'auth_register',
        'idle_flush',
        'tab_hidden',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::itemRules('');
    }

    public static function itemRules(string $prefix): array
    {
        return [
            $prefix.'slug' => ['required', 'string', 'max:160'],
            $prefix.'event_type' => ['required', 'string', Rule::in(self::ALLOWED_EVENT_TYPES)],
            $prefix.'scroll_depth' => ['nullable', 'integer', 'min:0', 'max:100'],
            $prefix.'target_label' => ['nullable', 'string', 'max:255'],
            $prefix.'from_slug' => ['nullable', 'string', 'max:160'],
            $prefix.'to_slug' => ['nullable', 'string', 'max:160'],
            $prefix.'search_query' => ['nullable', 'string', 'max:255'],
            $prefix.'duration_ms' => ['sometimes', 'integer', 'min:0', 'max:3600000'],
            $prefix.'device_type' => ['sometimes', 'string', Rule::in(['desktop', 'mobile', 'tablet'])],
            $prefix.'locale' => ['sometimes', 'string', 'max:16'],
            $prefix.'timezone' => ['nullable', 'string', 'max:64'],
            $prefix.'screen_resolution' => ['nullable', 'string', 'max:32'],
            $prefix.'session_id' => ['nullable', 'string', 'max:100'],
            $prefix.'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            $prefix.'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            $prefix.'accuracy_meters' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            $prefix.'geo_permission' => ['nullable', 'string', Rule::in(['granted', 'denied', 'prompt'])],
            $prefix.'geo_source' => ['nullable', 'string', Rule::in(['browser_gps', 'ip_geo', 'proxy_header', 'timezone_fallback'])],
            $prefix.'metadata' => ['nullable', 'array'],
            $prefix.'occurred_at' => ['nullable', 'date'],
            $prefix.'client_event_id' => ['nullable', 'string', 'max:191'],
        ];
    }
}

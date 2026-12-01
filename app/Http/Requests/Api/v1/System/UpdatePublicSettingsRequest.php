<?php

namespace App\Http\Requests\Api\v1\System;

use App\Rules\SafeUrlRule;
use App\Rules\ValidSlugRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePublicSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('system.settings') || $user->hasRole('admin'));
    }

    public function rules(): array
    {
        return [
            'default_entry_slug' => ['sometimes', 'string', 'max:120', new ValidSlugRule],
            'default_entry_mode' => ['sometimes', 'string', Rule::in(['render', 'redirect'])],
            'site_name' => ['sometimes', 'string', 'max:120'],
            'site_tagline' => ['sometimes', 'string', 'max:255'],
            'seo_title_template' => ['sometimes', 'string', 'max:120'],
            'seo_default_description' => ['sometimes', 'string', 'max:500'],
            'seo_default_keywords' => ['sometimes', 'string', 'max:255'],
            'seo_default_og_image' => ['nullable', 'string', 'max:500', new SafeUrlRule],
            'seo_robots' => ['sometimes', 'string', 'max:100'],
            'google_analytics_id' => ['nullable', 'string', 'max:60'],
            'google_tag_manager_id' => ['nullable', 'string', 'max:60'],
            'meta_pixel_id' => ['nullable', 'string', 'max:60'],
            'tracking_enabled' => ['sometimes', 'boolean'],
            'telemetry_batching_enabled' => ['sometimes', 'boolean'],
            'telemetry_flush_interval_seconds' => ['sometimes', 'integer', 'min:15', 'max:3600'],
            'telemetry_idle_timeout_seconds' => ['sometimes', 'integer', 'min:10', 'max:1800'],
            'ad_slots_enabled' => ['sometimes', 'boolean'],
            'sitemap_enabled' => ['sometimes', 'boolean'],
        ];
    }
}

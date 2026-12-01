<?php

namespace App\Http\Resources;

use App\Settings\PublicCmsSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $settings = $this->resource;
        assert($settings instanceof PublicCmsSettings);

        return [
            'default_entry_slug' => $settings->default_entry_slug,
            'default_entry_mode' => $settings->default_entry_mode,
            'site_name' => $settings->site_name,
            'site_tagline' => $settings->site_tagline,
            'seo_title_template' => $settings->seo_title_template,
            'seo_default_description' => $settings->seo_default_description,
            'seo_default_keywords' => $settings->seo_default_keywords,
            'seo_default_og_image' => $settings->seo_default_og_image,
            'seo_robots' => $settings->seo_robots,
            'google_analytics_id' => $settings->google_analytics_id,
            'google_tag_manager_id' => $settings->google_tag_manager_id,
            'meta_pixel_id' => $settings->meta_pixel_id,
            'tracking_enabled' => $settings->tracking_enabled,
            'telemetry_batching_enabled' => $settings->telemetry_batching_enabled,
            'telemetry_flush_interval_seconds' => $settings->telemetry_flush_interval_seconds,
            'telemetry_idle_timeout_seconds' => $settings->telemetry_idle_timeout_seconds,
            'ad_slots_enabled' => $settings->ad_slots_enabled,
            'sitemap_enabled' => $settings->sitemap_enabled,
        ];
    }
}

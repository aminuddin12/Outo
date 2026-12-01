<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class PublicCmsSettings extends Settings
{
    public string $default_entry_slug;

    public string $default_entry_mode;

    public string $site_name;

    public string $site_tagline;

    public string $seo_title_template;

    public string $seo_default_description;

    public string $seo_default_keywords;

    public ?string $seo_default_og_image;

    public string $seo_robots;

    public ?string $google_analytics_id;

    public ?string $google_tag_manager_id;

    public ?string $meta_pixel_id;

    public bool $tracking_enabled;

    public bool $telemetry_batching_enabled;

    public int $telemetry_flush_interval_seconds;

    public int $telemetry_idle_timeout_seconds;

    public bool $ad_slots_enabled;

    public bool $sitemap_enabled;

    public static function group(): string
    {
        return 'public_cms';
    }
}

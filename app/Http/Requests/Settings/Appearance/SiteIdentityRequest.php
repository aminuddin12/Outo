<?php

namespace App\Http\Requests\Settings\Appearance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SiteIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $robotsPresets = ['index,follow', 'noindex,follow', 'index,nofollow', 'noindex,nofollow'];

        return [
            'default_entry_slug' => ['nullable', 'string', 'max:255'],
            'default_entry_mode' => ['nullable', 'string', Rule::in(['render-directly', 'redirect-to-slug'])],
            'trailing_slash_policy' => ['nullable', 'string', Rule::in(['no-trailing-slash', 'force-trailing-slash'])],
            'site_name' => ['nullable', 'string', 'max:80'],
            'site_tagline' => ['nullable', 'string', 'max:160'],
            'seo_title_template' => ['nullable', 'string', 'max:255'],
            'seo_default_description' => ['nullable', 'string', 'max:160'],
            'seo_default_keywords' => ['nullable', 'array', 'max:15'],
            'seo_default_keywords.*' => ['nullable', 'string', 'max:100'],
            'seo_default_og_image' => ['nullable', 'string', 'max:255'],
            'seo_og_image_override' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
            'seo_robots' => ['nullable', 'string', Rule::in($robotsPresets)],
            'sitemap_enabled' => ['nullable', 'boolean'],
            'sitemap_include_public_pages' => ['nullable', 'boolean'],
            'sitemap_include_content' => ['nullable', 'boolean'],
            'sitemap_lastmod_enabled' => ['nullable', 'boolean'],
            'og_type' => ['nullable', 'string', Rule::in(['website', 'article', 'organization'])],
            'twitter_card_type' => ['nullable', 'string', Rule::in(['summary_large_image', 'summary'])],
            'twitter_handle' => ['nullable', 'string', 'max:30', 'regex:/^@?[A-Za-z0-9_]{1,30}$/'],
            'search_engine_verification' => ['nullable', 'array'],
            'search_engine_verification.google_search_console' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]{5,255}$/'],
            'search_engine_verification.bing_webmaster' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]{5,255}$/'],
            'search_engine_verification.yandex_pinterest' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]{5,255}$/'],
            'json_ld_schemas' => ['nullable', 'array'],
            'json_ld_schemas.organization' => ['nullable', 'boolean'],
            'json_ld_schemas.website' => ['nullable', 'boolean'],
            'json_ld_schemas.breadcrumb' => ['nullable', 'boolean'],
        ];
    }
}

<?php

namespace App\Support;

use App\Models\Cms\PublicPage;
use App\Services\System\LocalizationService;
use App\Settings\PublicCmsSettings;
use Illuminate\Http\Request;

class SeoMetaBuilder
{
    public function __construct(
        private readonly PublicCmsSettings $settings,
        private readonly LocalizationService $localizationService,
    ) {}

    public function build(PublicPage $page, Request $request, string $brandName, ?string $locale = null): array
    {
        $activeLocale = $locale ?? $this->localizationService->activeContentLocale($request);
        $rawTitle = $page->getTranslation('meta_title', $activeLocale)
            ?: $page->getTranslation('title', $activeLocale);

        $formattedTitle = str_replace(
            ['{title}', '{site}'],
            [$rawTitle, $brandName],
            $this->settings->seo_title_template,
        );

        $description = $page->getTranslation('meta_description', $activeLocale)
            ?: $page->getTranslation('description', $activeLocale)
            ?: $this->settings->seo_default_description;

        $canonical = $page->canonical_url
            ?: $request->url();

        $mediaOgImage = $page->getFirstMediaUrl('og_image');
        $ogImage = $mediaOgImage !== ''
            ? $mediaOgImage
            : ($page->og_image ?: $this->settings->seo_default_og_image);

        $localizationSettings = $this->localizationService->settings();
        $alternates = [];

        if ($localizationSettings->localized_routes_enabled) {
            foreach ($localizationSettings->supported_locales as $supportedLocale) {
                $alternates[(string) $supportedLocale] = $this->localizationService->localizedPathFor(
                    $request,
                    (string) $supportedLocale,
                    $localizationSettings,
                );
            }
        }

        return [
            'title' => $formattedTitle,
            'description' => $description,
            'keywords' => $page->getTranslation('meta_keywords', $activeLocale) ?: $this->settings->seo_default_keywords,
            'canonicalUrl' => $canonical,
            'robots' => $page->robots ?: $this->settings->seo_robots,
            'alternates' => $alternates,
            'og' => [
                'title' => $page->getTranslation('og_title', $activeLocale) ?: $rawTitle,
                'description' => $page->getTranslation('og_description', $activeLocale) ?: $description,
                'image' => $ogImage,
                'type' => 'website',
                'url' => $canonical,
                'locale' => $activeLocale,
            ],
            'structuredData' => $page->structured_data ?? [
                '@context' => 'https://schema.org',
                '@type' => 'WebPage',
                'name' => $rawTitle,
                'description' => $description,
                'inLanguage' => $activeLocale,
                'url' => $canonical,
            ],
            'tracking' => $this->buildTracking($page),
        ];
    }

    public function buildTracking(PublicPage $page): array
    {
        if (! $this->settings->tracking_enabled) {
            return [
                'enabled' => false,
                'googleAnalyticsId' => null,
                'googleTagManagerId' => null,
                'metaPixelId' => null,
                'customEvents' => [],
            ];
        }

        $pageTracking = is_array($page->tracking_config) ? $page->tracking_config : [];

        return [
            'enabled' => true,
            'googleAnalyticsId' => $pageTracking['google_analytics_id'] ?? $this->settings->google_analytics_id,
            'googleTagManagerId' => $pageTracking['google_tag_manager_id'] ?? $this->settings->google_tag_manager_id,
            'metaPixelId' => $pageTracking['meta_pixel_id'] ?? $this->settings->meta_pixel_id,
            'customEvents' => $pageTracking['custom_events'] ?? [],
        ];
    }
}

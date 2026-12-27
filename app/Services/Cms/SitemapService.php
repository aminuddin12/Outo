<?php

namespace App\Services\Cms;

use App\Helpers\SlugHelper;
use App\Models\Cms\PublicPage;
use App\Services\System\LocalizationService;
use App\Settings\PublicCmsSettings;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapService
{
    public function __construct(
        private readonly PublicCmsSettings $settings,
        private readonly LocalizationService $localizationService,
    ) {}

    public function build(): Sitemap
    {
        $sitemap = Sitemap::create();
        $defaultSlug = SlugHelper::normalize($this->settings->default_entry_slug);
        $localizationSettings = $this->localizationService->settings();

        $pages = PublicPage::query()
            ->published()
            ->where('robots', 'NOT LIKE', '%noindex%')
            ->ordered()
            ->get();

        foreach ($pages as $page) {
            $isDefault = $page->slug === $defaultSlug;
            $path = $isDefault ? '/' : '/'.$page->slug;

            $urlTag = Url::create(url($path))
                ->setLastModificationDate($page->updated_at ?? now())
                ->setChangeFrequency($isDefault ? Url::CHANGE_FREQUENCY_DAILY : Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority($isDefault ? 1.0 : 0.8);

            if ($localizationSettings->localized_routes_enabled) {
                foreach ($localizationSettings->supported_locales as $locale) {
                    $localeCode = (string) $locale;
                    $localizedPath = ($localeCode === $localizationSettings->default_locale && $localizationSettings->hide_default_locale_in_url)
                        ? $path
                        : '/'.$localeCode.($isDefault ? '' : '/'.$page->slug);

                    $urlTag->addAlternate(url($localizedPath), $localeCode);
                }
            }

            $sitemap->add($urlTag);
        }

        return $sitemap;
    }

    public function renderXml(): string
    {
        return $this->build()->render();
    }

    public function writeToFile(string $path): void
    {
        $this->build()->writeToFile($path);
    }
}

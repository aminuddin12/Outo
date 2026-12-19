<?php

namespace App\Services\Cms;

use App\Helpers\SlugHelper;
use App\Models\Cms\PublicPage;
use App\Services\System\LocalizationService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Http\Request;
use Spatie\Tags\Tag;

class PublishedContentApiService
{
    private const MAX_SECTIONS = 100;

    private const MAX_TAGS = 50;

    private const MAX_MEDIA_ITEMS = 100;

    public function __construct(
        private readonly LocalizationService $localizationService,
        private readonly PublicRenderResolver $renderResolver,
    ) {}

    public function findPublishedPage(string $slug, Request $request): ?PublicPage
    {
        $normalizedSlug = SlugHelper::normalize($slug);

        if (mb_strlen($normalizedSlug) > 255) {
            return null;
        }

        $tagModel = new Tag;

        $page = PublicPage::query()
            ->published()
            ->where('slug', $normalizedSlug)
            ->with([
                'activeSections' => fn (HasMany $query) => $query
                    ->select(['id', 'public_page_id', 'section_key', 'type', 'payload', 'translations', 'sort_order', 'is_active'])
                    ->limit(self::MAX_SECTIONS),
                'tags' => fn (MorphToMany $query) => $query
                    ->orderBy($tagModel->getTable().'.'.$tagModel->getKeyName())
                    ->limit(self::MAX_TAGS),
                'media' => fn (MorphMany $query) => $query
                    ->orderBy('media.order_column')
                    ->orderBy('media.id')
                    ->limit(self::MAX_MEDIA_ITEMS),
            ])
            ->first();

        if (! $page instanceof PublicPage) {
            return null;
        }

        $locale = $this->localizationService->activeContentLocale($request);
        $fallbackLocale = $this->localizationService->settings()->fallback_locale;
        $page->setLocale($locale);
        $request->attributes->set('platform_content_locale', $locale);
        $request->attributes->set('platform_content_fallback_locale', $fallbackLocale);

        return $page;
    }
}

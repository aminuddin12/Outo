<?php

namespace App\Services\Cms;

use App\Helpers\SlugHelper;
use App\Models\Cms\CmsPresentationAssignment;
use App\Models\Cms\CmsPresentationProfile;
use App\Models\Cms\CmsPresentationRevision;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use App\Services\System\LocalizationService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicRenderResolver
{
    private const CACHE_TTL_SECONDS = 300;

    private const CACHE_VERSION_KEY = 'public_render:version';

    public function __construct(
        private readonly CacheRepository $cache,
        private readonly LocalizationService $localizationService,
        private readonly PresentationSchemaRegistry $schemaRegistry,
    ) {}

    public function resolveForPage(string $slug, Request $request): array
    {
        $normalizedSlug = SlugHelper::normalize($slug);
        $contentLocale = $this->localizationService->activeContentLocale($request);
        $fallbackLocale = $this->localizationService->settings()->fallback_locale;

        if (! $this->presentationTablesAvailable()) {
            return $this->buildPagePayload($normalizedSlug, $contentLocale, $fallbackLocale, $request);
        }

        $cacheKey = $this->buildCacheKey('page', $normalizedSlug, $contentLocale);

        return $this->cache->remember($cacheKey, self::CACHE_TTL_SECONDS, fn (): array => $this->buildPagePayload($normalizedSlug, $contentLocale, $fallbackLocale, $request));
    }

    private function buildPagePayload(string $normalizedSlug, string $contentLocale, string $fallbackLocale, Request $request): array
    {
        $page = PublicPage::query()
            ->published()
            ->bySlug($normalizedSlug)
            ->with(['activeSections', 'tags', 'media', 'headerNavigation', 'footerNavigation'])
            ->first();

        if (! $page instanceof PublicPage) {
            return [
                'found' => false,
                'message' => 'Page not found.',
            ];
        }

        $page->setLocale($contentLocale);

        $presentation = $this->resolvePresentation($page, $request);
        $content = $this->resolveContent($page, $contentLocale, $fallbackLocale);

        return [
            'found' => true,
            'page' => array_merge(
                $presentation,
                $content,
                [
                    'schema_version' => $presentation['schema_version'] ?? $this->schemaRegistry::SCHEMA_VERSION,
                    'locale' => $contentLocale,
                    'fallback_locale' => $fallbackLocale,
                ]
            ),
        ];
    }

    private function resolvePresentation(PublicPage $page, Request $request): array
    {
        $presentation = [
            'presentation_revision' => null,
            'content_revision' => null,
            'schema_version' => PresentationSchemaRegistry::SCHEMA_VERSION,
            'theme' => [],
            'layout' => [],
            'navigation' => [],
            'content' => [],
            'motion' => [],
            'accessibility' => [],
        ];

        $assignment = $this->findAssignmentForPage($page);

        if (! $assignment instanceof CmsPresentationAssignment) {
            return $presentation;
        }

        $profile = $assignment->profile;

        if (! $profile instanceof CmsPresentationProfile || ! $profile->is_active) {
            return $presentation;
        }

        $revision = $this->resolvePublishedRevision($profile, $assignment);

        if (! $revision instanceof CmsPresentationRevision) {
            return $presentation;
        }

        $presentation['presentation_revision'] = $revision->revision_number;
        $presentation['content_revision'] = $revision->revision_number;
        $presentation['schema_version'] = $revision->schema_version;

        $snapshot = is_array($revision->snapshot) ? $revision->snapshot : [];

        foreach (['theme', 'layout', 'navigation', 'content', 'motion', 'accessibility'] as $category) {
            if (isset($snapshot[$category]) && is_array($snapshot[$category])) {
                $presentation[$category] = $snapshot[$category];
            }
        }

        return $presentation;
    }

    private function resolvePublishedRevision(CmsPresentationProfile $profile, CmsPresentationAssignment $assignment): ?CmsPresentationRevision
    {
        $activeRevision = $profile->activeRevision;
        $pinnedRevision = $assignment->pinnedRevision;

        if ($pinnedRevision instanceof CmsPresentationRevision) {
            if ($profile->active_revision_id === null || $pinnedRevision->id === $profile->active_revision_id || $pinnedRevision->id !== $profile->draft_revision_id) {
                return $pinnedRevision;
            }
        }

        return $activeRevision instanceof CmsPresentationRevision ? $activeRevision : null;
    }

    private function findAssignmentForPage(PublicPage $page): ?CmsPresentationAssignment
    {
        if (! $this->presentationTablesAvailable()) {
            return null;
        }

        $targets = [
            [CmsPresentationAssignment::TARGET_PAGE, $page->id],
            [CmsPresentationAssignment::TARGET_PAGE_TYPE, null],
            [CmsPresentationAssignment::TARGET_PAGE_GROUP, null],
            [CmsPresentationAssignment::TARGET_NAVIGATION, $page->header_navigation_id],
        ];

        if ($page->header_navigation_id !== null) {
            $targets[] = [CmsPresentationAssignment::TARGET_NAVIGATION, null];
        }

        $targets[] = [CmsPresentationAssignment::TARGET_SITE, null];

        foreach ($targets as [$targetType, $targetId]) {
            $query = CmsPresentationAssignment::query()
                ->where('target_type', $targetType)
                ->with(['profile.activeRevision', 'pinnedRevision']);

            if ($targetId === null) {
                $query->whereNull('target_id');
            } else {
                $query->where('target_id', $targetId);
            }

            $assignment = $query->first();

            if ($assignment?->profile instanceof CmsPresentationProfile && $assignment->profile->is_active) {
                return $assignment;
            }
        }

        return null;
    }

    private function presentationTablesAvailable(): bool
    {
        return Schema::hasTable('cms_presentation_assignments')
            && Schema::hasTable('cms_presentation_profiles')
            && Schema::hasTable('cms_presentation_revisions');
    }

    private function resolveContent(PublicPage $page, string $contentLocale, string $fallbackLocale): array
    {
        $sections = [];

        foreach ($page->activeSections as $section) {
            if (! $section instanceof PublicSection) {
                continue;
            }

            $sections[] = [
                'id' => $section->section_key,
                'type' => $section->type,
                ...$section->resolvePayload($contentLocale, $fallbackLocale),
            ];
        }

        $tags = $page->tags->pluck('name')->values()->all();

        return [
            'slug' => $page->slug,
            'title' => $page->getTranslation('title', $contentLocale),
            'description' => $page->getTranslation('description', $contentLocale) ?? '',
            'seo' => [
                'title' => $page->getTranslation('meta_title', $contentLocale),
                'description' => $page->getTranslation('meta_description', $contentLocale),
                'keywords' => $page->getTranslation('meta_keywords', $contentLocale),
                'canonical_url' => $page->canonical_url,
                'robots' => $page->robots,
                'og_title' => $page->getTranslation('og_title', $contentLocale),
                'og_description' => $page->getTranslation('og_description', $contentLocale),
                'og_image' => $page->og_image,
                'structured_data' => $page->structured_data,
            ],
            'tags' => $tags,
            'sections' => array_values($sections),
        ];
    }

    private function cacheVersion(): int
    {
        $version = $this->cache->get(self::CACHE_VERSION_KEY, 1);

        return is_numeric($version) ? max((int) $version, 1) : 1;
    }

    private function buildCacheKey(string $type, string $slug, string $locale): string
    {
        return sprintf('public_render:v%d:%s:%s:%s', $this->cacheVersion(), $type, $slug, $locale);
    }

    public function invalidateForPage(string $slug, string $locale): void
    {
        $normalizedSlug = SlugHelper::normalize($slug);
        $this->cache->forget($this->buildCacheKey('page', $normalizedSlug, $locale));
    }

    public function invalidateAll(): void
    {
        $this->cache->forever(self::CACHE_VERSION_KEY, $this->cacheVersion() + 1);
    }
}

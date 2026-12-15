<?php

namespace App\Http\Resources;

use App\Models\Cms\CmsDeletionArchive;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resource = $this->resource;

        if ($resource instanceof PublicPage) {
            $status = $resource->trashed()
                ? 'deleted'
                : ($resource->status ?: ($resource->is_published ? 'published' : 'draft'));

            $titleTranslations = $resource->getTranslations('title');
            $availableLocales = array_values(array_unique(array_filter(array_keys($titleTranslations), fn (mixed $key): bool => is_string($key) && $key !== '' && filled($titleTranslations[$key]))));
            sort($availableLocales);

            $sectionsCount = $resource->relationLoaded('sections') ? $resource->sections->count() : 0;
            $structuredData = is_array($resource->structured_data) ? $resource->structured_data : [];
            $ogMediaType = isset($structuredData['og_media_type']) && is_string($structuredData['og_media_type'])
                ? $structuredData['og_media_type']
                : 'image';
            $ogVideoUrl = isset($structuredData['og_video_url']) && is_string($structuredData['og_video_url'])
                ? $structuredData['og_video_url']
                : null;

            $systemNotices = [];
            if (blank($resource->meta_title) || blank($resource->meta_description)) {
                $systemNotices[] = 'missing_seo_meta';
            }
            if (blank($resource->og_image) && blank($ogVideoUrl)) {
                $systemNotices[] = 'missing_og_media';
            }
            if ($sectionsCount === 0) {
                $systemNotices[] = 'empty_sections';
            }
            if (count($availableLocales) < 2) {
                $systemNotices[] = 'incomplete_translations';
            }
            if ($status === 'need_review') {
                $systemNotices[] = 'pending_review';
            } elseif ($status === 'draft') {
                $systemNotices[] = 'unpublished_draft';
            } elseif ($status === 'deleted') {
                $systemNotices[] = 'soft_deleted';
            }

            $viewsCount = $resource->getAttribute('views_count');
            $deletionArchive = $resource->relationLoaded('deletionArchive')
                ? $resource->getRelation('deletionArchive')
                : null;

            return [
                'id' => $resource->id,
                'slug' => $resource->slug,
                'title' => $resource->title,
                'description' => $resource->description ?? '',
                'meta_title' => $resource->meta_title,
                'meta_description' => $resource->meta_description,
                'meta_keywords' => $resource->meta_keywords,
                'canonical_url' => $resource->canonical_url,
                'robots' => $resource->robots,
                'og_title' => $resource->og_title,
                'og_description' => $resource->og_description,
                'og_image' => $resource->og_image,
                'og_media_type' => $ogMediaType,
                'og_video_url' => $ogVideoUrl,
                'structured_data' => $resource->structured_data,
                'tracking_config' => $resource->tracking_config,
                'is_published' => $resource->is_published,
                'status' => $status,
                'is_nav_visible' => $resource->is_nav_visible,
                'sort_order' => $resource->sort_order,
                'header_navigation_id' => $resource->header_navigation_id,
                'footer_navigation_id' => $resource->footer_navigation_id,
                'header_navigation_name' => $resource->relationLoaded('headerNavigation') ? $resource->headerNavigation?->name : null,
                'footer_navigation_name' => $resource->relationLoaded('footerNavigation') ? $resource->footerNavigation?->name : null,
                'created_by' => $resource->created_by,
                'updated_by' => $resource->updated_by,
                'created_by_name' => $resource->relationLoaded('creator') ? $resource->creator?->name : null,
                'updated_by_name' => $resource->relationLoaded('updater') ? $resource->updater?->name : null,
                'views_count' => is_numeric($viewsCount) ? (int) $viewsCount : 0,
                'available_locales' => $availableLocales,
                'system_notices' => $systemNotices,
                'published_at' => $this->formatTimestamp($resource->getAttribute('published_at')),
                'deleted_at' => $this->formatTimestamp($resource->getAttribute('deleted_at')),
                'purge_at' => $this->formatTimestamp($resource->getAttribute('purge_at')),
                'is_deleted' => $resource->trashed(),
                'deletion_archive_status' => $deletionArchive instanceof CmsDeletionArchive
                    ? $deletionArchive->status
                    : null,
                'tags' => $resource->relationLoaded('tags')
                    ? $resource->tags->pluck('name')->values()->all()
                    : [],
                'sections' => $resource->relationLoaded('sections')
                    ? $resource->sections->map(fn (PublicSection $section): array => [
                        'id' => $section->id,
                        'public_page_id' => $section->public_page_id,
                        'section_key' => $section->section_key,
                        'type' => $section->type,
                        'payload' => $section->payload,
                        'translations' => $section->translations ?? [],
                        'sort_order' => $section->sort_order,
                        'is_active' => $section->is_active,
                    ])->values()->all()
                    : [],
                'media' => $resource->relationLoaded('media')
                    ? MediaResource::collection($resource->media)->resolve($request)
                    : [],
                'translations' => [
                    'title' => $resource->getTranslations('title'),
                    'description' => $resource->getTranslations('description'),
                    'meta_title' => $resource->getTranslations('meta_title'),
                    'meta_description' => $resource->getTranslations('meta_description'),
                    'meta_keywords' => $resource->getTranslations('meta_keywords'),
                    'og_title' => $resource->getTranslations('og_title'),
                    'og_description' => $resource->getTranslations('og_description'),
                ],
                'updated_at' => $resource->updated_at?->toISOString(),
            ];
        }

        assert(is_array($resource));

        return [
            'slug' => $resource['slug'],
            'locale' => $resource['locale'] ?? app()->getLocale(),
            'title' => $resource['title'],
            'description' => $resource['description'],
            'seo' => $resource['seo'] ?? null,
            'adSlots' => $resource['adSlots'] ?? [],
            'tags' => $resource['tags'] ?? [],
            'rhythm' => $resource['rhythm'] ?? 'default',
            'sections' => $resource['sections'],
        ];
    }

    private function formatTimestamp(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toISOString();
        }

        if (is_string($value)) {
            return CarbonImmutable::parse($value)->toISOString();
        }

        return null;
    }
}

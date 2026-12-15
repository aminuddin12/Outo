<?php

namespace App\Http\Resources;

use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Tags\Tag;

class PublishedContentPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $page = $this->resource;
        assert($page instanceof PublicPage);
        $locale = $request->attributes->get('platform_content_locale');
        $fallbackLocale = $request->attributes->get('platform_content_fallback_locale');
        $locale = is_string($locale) ? $locale : app()->getLocale();
        $fallbackLocale = is_string($fallbackLocale) ? $fallbackLocale : config('app.fallback_locale');

        $sections = [];

        foreach ($page->activeSections as $section) {
            if (! $section instanceof PublicSection) {
                continue;
            }

            $sections[] = [
                'key' => $section->section_key,
                'type' => $section->type,
                'payload' => $section->resolvePayload($locale, (string) $fallbackLocale),
            ];
        }

        $tags = [];

        foreach ($page->tags as $tag) {
            if ($tag instanceof Tag) {
                $tags[] = $tag->getTranslation('name', $locale);
            }
        }

        $media = [];

        foreach ($page->media as $item) {
            $customProperties = $item->custom_properties;
            $alt = $customProperties['alt'] ?? null;

            $media[] = [
                'collection' => $item->collection_name,
                'url' => $item->getUrl(),
                'mime_type' => $item->mime_type,
                'size' => $item->size,
                'alt' => is_string($alt) ? $alt : null,
            ];
        }

        return [
            'schema_version' => 1,
            'page' => [
                'slug' => $page->slug,
                'locale' => $locale,
                'title' => $page->getTranslation('title', $locale),
                'description' => $page->getTranslation('description', $locale) ?? '',
                'seo' => [
                    'title' => $page->getTranslation('meta_title', $locale),
                    'description' => $page->getTranslation('meta_description', $locale),
                    'keywords' => $page->getTranslation('meta_keywords', $locale),
                    'canonical_url' => $page->canonical_url,
                    'robots' => $page->robots,
                    'og_title' => $page->getTranslation('og_title', $locale),
                    'og_description' => $page->getTranslation('og_description', $locale),
                    'og_image' => $page->og_image,
                    'structured_data' => $page->structured_data,
                ],
                'published_at' => $this->formatTimestamp($page->getAttribute('published_at')),
                'updated_at' => $this->formatTimestamp($page->getAttribute('updated_at')),
            ],
            'sections' => $sections,
            'tags' => $tags,
            'media' => $media,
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

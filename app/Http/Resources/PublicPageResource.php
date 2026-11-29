<?php

namespace App\Http\Resources;

use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resource = $this->resource;

        if ($resource instanceof PublicPage) {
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
                'structured_data' => $resource->structured_data,
                'tracking_config' => $resource->tracking_config,
                'is_published' => $resource->is_published,
                'is_nav_visible' => $resource->is_nav_visible,
                'sort_order' => $resource->sort_order,
                'header_navigation_id' => $resource->header_navigation_id,
                'footer_navigation_id' => $resource->footer_navigation_id,
                'header_navigation_name' => $resource->relationLoaded('headerNavigation') ? $resource->headerNavigation?->name : null,
                'footer_navigation_name' => $resource->relationLoaded('footerNavigation') ? $resource->footerNavigation?->name : null,
                'published_at' => $resource->published_at?->toISOString(),
                'tags' => $resource->relationLoaded('tags')
                    ? $resource->tags->pluck('name')->values()->all()
                    : [],
                'sections' => $resource->relationLoaded('sections')
                    ? $resource->sections->map(fn (PublicSection $section): array => [
                        'id' => $section->id,
                        'section_key' => $section->section_key,
                        'type' => $section->type,
                        'payload' => $section->payload,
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
}

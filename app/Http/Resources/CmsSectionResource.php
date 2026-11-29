<?php

namespace App\Http\Resources;

use App\Models\Cms\PublicSection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CmsSectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $section = $this->resource;
        assert($section instanceof PublicSection);

        return [
            'id' => $section->id,
            'public_page_id' => $section->public_page_id,
            'page_title' => $section->relationLoaded('page') ? $section->page?->title : null,
            'page_slug' => $section->relationLoaded('page') ? $section->page?->slug : null,
            'section_key' => $section->section_key,
            'type' => $section->type,
            'payload' => $section->payload ?? [],
            'translations' => $section->translations ?? [],
            'sort_order' => $section->sort_order,
            'is_active' => $section->is_active,
            'updated_at' => $section->updated_at?->toISOString(),
        ];
    }
}

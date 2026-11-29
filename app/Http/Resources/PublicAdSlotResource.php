<?php

namespace App\Http\Resources;

use App\Models\Cms\PublicAdSlot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicAdSlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $slot = $this->resource;
        assert($slot instanceof PublicAdSlot);

        return [
            'id' => $slot->id,
            'key' => $slot->key,
            'name' => $slot->name,
            'placement' => $slot->placement,
            'format' => $slot->format,
            'page_slug' => $slot->page_slug,
            'badge' => $slot->badge,
            'title' => $slot->title,
            'description' => $slot->description,
            'cta_label' => $slot->cta_label,
            'target_url' => $slot->target_url,
            'image_url' => $slot->image_url,
            'sponsor_name' => $slot->sponsor_name,
            'is_active' => $slot->is_active,
            'priority' => $slot->priority,
            'starts_at' => $slot->starts_at?->toISOString(),
            'ends_at' => $slot->ends_at?->toISOString(),
            'impressions_count' => $slot->impressions_count,
            'clicks_count' => $slot->clicks_count,
            'translations' => [
                'badge' => $slot->getTranslations('badge'),
                'title' => $slot->getTranslations('title'),
                'description' => $slot->getTranslations('description'),
                'cta_label' => $slot->getTranslations('cta_label'),
            ],
            'updated_at' => $slot->updated_at?->toISOString(),
        ];
    }
}

<?php

namespace App\Services\Cms;

use App\Models\Cms\PublicAdSlot;
use App\Settings\PublicCmsSettings;
use Illuminate\Support\Collection;

class AdSlotService
{
    public function __construct(
        private readonly PublicCmsSettings $settings,
    ) {}

    public function activeForPage(string $slug, bool $trackImpressions = true, ?string $locale = null): array
    {
        if (! $this->settings->ad_slots_enabled) {
            return [];
        }

        $slots = PublicAdSlot::query()
            ->active()
            ->withinSchedule()
            ->forPage($slug)
            ->prioritized()
            ->get();

        if ($trackImpressions && $slots->isNotEmpty()) {
            PublicAdSlot::query()
                ->whereIn('id', $slots->pluck('id')->all())
                ->increment('impressions_count');
        }

        return $this->mapSlots($slots, $locale ?? app()->getLocale());
    }

    public function recordClick(PublicAdSlot $adSlot): string
    {
        $adSlot->increment('clicks_count');

        return $adSlot->target_url;
    }

    private function mapSlots(Collection $slots, string $locale): array
    {
        return $slots->map(function (PublicAdSlot $slot) use ($locale): array {
            $creativeUrl = $slot->getFirstMediaUrl('creative');

            return [
                'id' => $slot->id,
                'key' => $slot->key,
                'name' => $slot->name,
                'placement' => $slot->placement,
                'format' => $slot->format,
                'badge' => $slot->getTranslation('badge', $locale),
                'title' => $slot->getTranslation('title', $locale),
                'description' => $slot->getTranslation('description', $locale),
                'ctaLabel' => $slot->getTranslation('cta_label', $locale),
                'targetUrl' => route('public.ad.visit', $slot),
                'rawTargetUrl' => $slot->target_url,
                'imageUrl' => $creativeUrl !== '' ? $creativeUrl : $slot->image_url,
                'sponsorName' => $slot->sponsor_name,
            ];
        })->values()->all();
    }
}

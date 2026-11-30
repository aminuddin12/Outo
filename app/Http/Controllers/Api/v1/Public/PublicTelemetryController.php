<?php

namespace App\Http\Controllers\Api\v1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Public\StorePublicTelemetryRequest;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicPageEvent;
use Illuminate\Http\JsonResponse;

class PublicTelemetryController extends Controller
{
    public function store(StorePublicTelemetryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $pageId = PublicPage::query()->where('slug', $validated['slug'])->value('id');

        $event = PublicPageEvent::query()->create([
            'public_page_id' => $pageId,
            'slug' => $validated['slug'],
            'event_type' => $validated['event_type'],
            'scroll_depth' => $validated['scroll_depth'] ?? null,
            'target_label' => $validated['target_label'] ?? null,
            'from_slug' => $validated['from_slug'] ?? null,
            'to_slug' => $validated['to_slug'] ?? null,
            'search_query' => $validated['search_query'] ?? null,
            'duration_ms' => $validated['duration_ms'] ?? 0,
            'device_type' => $validated['device_type'] ?? 'desktop',
            'locale' => $validated['locale'] ?? app()->getLocale(),
        ]);

        return response()->json([
            'id' => $event->id,
            'recorded' => true,
        ], 201);
    }
}

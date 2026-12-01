<?php

namespace App\Http\Controllers\Api\v1\Public;

use App\Helpers\IpFingerprintHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Public\StorePublicTelemetryBatchRequest;
use App\Http\Requests\Api\v1\Public\StorePublicTelemetryRequest;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicPageEvent;
use App\Models\System\PublicVisitLog;
use App\Services\Analitics\VisitorEnrichmentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicTelemetryController extends Controller
{
    public function __construct(
        private readonly VisitorEnrichmentService $visitorEnrichmentService,
    ) {}

    public function store(StorePublicTelemetryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $ipAddress = IpFingerprintHelper::resolveIp($request);
        $ipHash = IpFingerprintHelper::hashIp($ipAddress);
        $result = $this->persistEvent($request, $validated, $ipAddress, $ipHash);

        return response()->json([
            'id' => $result['event']->id,
            'recorded' => true,
            'location' => $result['location'],
        ], 201);
    }

    public function storeBatch(StorePublicTelemetryBatchRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $items = $validated['events'];
        $ipAddress = IpFingerprintHelper::resolveIp($request);
        $ipHash = IpFingerprintHelper::hashIp($ipAddress);

        $slugs = collect($items)->pluck('slug')->filter()->unique()->values()->all();
        $pageIdBySlug = PublicPage::query()
            ->whereIn('slug', $slugs)
            ->pluck('id', 'slug')
            ->all();

        $createdIds = [];
        $lastLocation = null;

        foreach ($items as $item) {
            $result = $this->persistEvent($request, $item, $ipAddress, $ipHash, $pageIdBySlug);
            $createdIds[] = $result['event']->id;
            $lastLocation = $result['location'];
        }

        return response()->json([
            'recorded' => true,
            'count' => count($createdIds),
            'ids' => $createdIds,
            'location' => $lastLocation,
        ], 201);
    }

    private function persistEvent(
        Request $request,
        array $validated,
        string $ipAddress,
        string $ipHash,
        array $pageIdBySlug = [],
    ): array {
        $pageId = $pageIdBySlug[$validated['slug']] ?? PublicPage::query()->where('slug', $validated['slug'])->value('id');
        $enrichment = $this->visitorEnrichmentService->fromRequest($request, $validated);
        $sessionId = $validated['session_id'] ?? ($request->hasSession() ? $request->session()->getId() : null);

        $occurredAt = now();
        if (isset($validated['occurred_at']) && is_string($validated['occurred_at'])) {
            try {
                $occurredAt = CarbonImmutable::parse($validated['occurred_at']);
            } catch (\Throwable) {
                $occurredAt = now();
            }
        }

        $event = PublicPageEvent::query()->create([
            'public_page_id' => $pageId,
            'session_id' => $sessionId,
            'user_id' => $request->user()?->id,
            'slug' => $validated['slug'],
            'event_type' => $validated['event_type'],
            'scroll_depth' => $validated['scroll_depth'] ?? null,
            'target_label' => $validated['target_label'] ?? null,
            'from_slug' => $validated['from_slug'] ?? null,
            'to_slug' => $validated['to_slug'] ?? null,
            'search_query' => $validated['search_query'] ?? null,
            'duration_ms' => $validated['duration_ms'] ?? 0,
            'device_type' => $enrichment['device_type'],
            'locale' => $enrichment['language'],
            'continent' => $enrichment['continent'],
            'ip_address' => $ipAddress,
            'ip_hash' => $ipHash,
            'user_agent' => $enrichment['user_agent'],
            'browser' => $enrichment['browser'],
            'os' => $enrichment['os'],
            'country_code' => $enrichment['country_code'],
            'country_name' => $enrichment['country_name'],
            'region_name' => $enrichment['region_name'],
            'city' => $enrichment['city'],
            'district' => $enrichment['district'],
            'village' => $enrichment['village'],
            'latitude' => $enrichment['latitude'],
            'longitude' => $enrichment['longitude'],
            'accuracy_meters' => $enrichment['accuracy_meters'],
            'geo_source' => $enrichment['geo_source'],
            'geo_permission' => $enrichment['geo_permission'],
            'timezone' => $enrichment['timezone'],
            'screen_resolution' => $enrichment['screen_resolution'],
            'metadata' => $validated['metadata'] ?? null,
            'occurred_at' => $occurredAt,
        ]);

        if ($enrichment['geo_source'] === 'browser_gps' && $enrichment['latitude'] !== null && $enrichment['longitude'] !== null) {
            $gpsPayload = [
                'continent' => $enrichment['continent'],
                'country_code' => $enrichment['country_code'],
                'country_name' => $enrichment['country_name'],
                'region_name' => $enrichment['region_name'],
                'city' => $enrichment['city'],
                'district' => $enrichment['district'],
                'village' => $enrichment['village'],
                'latitude' => $enrichment['latitude'],
                'longitude' => $enrichment['longitude'],
                'accuracy_meters' => $enrichment['accuracy_meters'],
                'geo_source' => 'browser_gps',
                'geo_permission' => 'granted',
                'timezone' => $enrichment['timezone'],
                'screen_resolution' => $enrichment['screen_resolution'],
            ];

            $newAccuracy = $enrichment['accuracy_meters'];

            PublicVisitLog::query()
                ->where('ip_hash', $ipHash)
                ->where('visited_at', '>=', now()->subMinutes(30))
                ->where(function ($query) use ($newAccuracy): void {
                    $query->where('geo_source', '!=', 'browser_gps');
                    if ($newAccuracy !== null) {
                        $query->orWhereNull('accuracy_meters')
                            ->orWhere('accuracy_meters', '>', $newAccuracy);
                    }
                })
                ->update($gpsPayload);
        }

        return [
            'event' => $event,
            'location' => [
                'continent' => $enrichment['continent'],
                'country_code' => $enrichment['country_code'],
                'country_name' => $enrichment['country_name'],
                'region_name' => $enrichment['region_name'],
                'city' => $enrichment['city'],
                'district' => $enrichment['district'],
                'village' => $enrichment['village'],
                'latitude' => $enrichment['latitude'],
                'longitude' => $enrichment['longitude'],
                'geo_source' => $enrichment['geo_source'],
            ],
        ];
    }
}

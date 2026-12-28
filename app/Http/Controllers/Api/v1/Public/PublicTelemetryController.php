<?php

namespace App\Http\Controllers\Api\v1\Public;

use App\Helpers\IpFingerprintHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Public\StorePublicTelemetryBatchRequest;
use App\Http\Requests\Api\v1\Public\StorePublicTelemetryRequest;
use App\Http\Responses\ApiResponse;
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

        // Idempotency: jika client_event_id sudah pernah dipakai, kembalikan event lama
        if (filled($validated['client_event_id'] ?? null)) {
            $existing = PublicPageEvent::query()
                ->where('client_event_id', $validated['client_event_id'])
                ->first();
            if ($existing instanceof PublicPageEvent) {
                return ApiResponse::success([
                    'id' => $existing->id,
                    'recorded' => true,
                    'location' => $this->locationSummary($existing),
                    'duplicate' => true,
                ]);
            }
        }

        $result = $this->persistEvent($request, $validated, $ipAddress, $ipHash);

        return ApiResponse::created([
            'id' => $result['event']->id,
            'recorded' => true,
            'location' => $result['location'],
        ]);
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
        $duplicateIds = [];
        $lastLocation = null;

        foreach ($items as $item) {
            // Idempotency: skip jika client_event_id sudah ada
            if (filled($item['client_event_id'] ?? null)) {
                $existing = PublicPageEvent::query()
                    ->where('client_event_id', $item['client_event_id'])
                    ->first();
                if ($existing instanceof PublicPageEvent) {
                    $duplicateIds[] = $existing->id;
                    $lastLocation = $this->locationSummary($existing);

                    continue;
                }
            }

            $result = $this->persistEvent($request, $item, $ipAddress, $ipHash, $pageIdBySlug);
            $createdIds[] = $result['event']->id;
            $lastLocation = $result['location'];
        }

        return ApiResponse::created([
            'recorded' => true,
            'count' => count($createdIds),
            'duplicate_count' => count($duplicateIds),
            'ids' => $createdIds,
            'duplicate_ids' => $duplicateIds,
            'location' => $lastLocation,
        ]);
    }

    private function locationSummary(PublicPageEvent $event): array
    {
        return [
            'continent' => $event->continent,
            'country_code' => $event->country_code,
            'country_name' => $event->country_name,
            'region_name' => $event->region_name,
            'city' => $event->city,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'geo_source' => $event->geo_source,
        ];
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
            'search_query' => $this->sanitizeSearchQuery($validated['search_query'] ?? null),
            'duration_ms' => $validated['duration_ms'] ?? 0,
            'device_type' => $enrichment['device_type'],
            'locale' => $enrichment['language'],
            'continent' => $enrichment['continent'],
            'ip_address' => IpFingerprintHelper::maskIp($ipAddress),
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
            'metadata' => $this->sanitizeMetadata($validated['metadata'] ?? null),
            'client_event_id' => $validated['client_event_id'] ?? null,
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

    private function sanitizeSearchQuery(?string $query): ?string
    {
        if (! filled($query)) {
            return null;
        }

        // Redact query yang terlalu panjang atau mengandung pola sensitif (email, token, dll)
        if (strlen($query) > 255) {
            return substr($query, 0, 255).'...';
        }

        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $query)) {
            return '[redacted:email]';
        }

        return $query;
    }

    private function sanitizeMetadata(?array $metadata): ?array
    {
        if (! is_array($metadata) || $metadata === []) {
            return null;
        }

        $sanitized = [];
        foreach ($metadata as $key => $value) {
            $key = is_string($key) ? $key : (string) $key;

            // Skip kunci yang berisiko menyimpan PII/token
            if (preg_match('/(password|token|secret|key|api_|session|cookie|auth|credential)/i', $key)) {
                continue;
            }

            if (is_string($value) && strlen($value) > 500) {
                $value = substr($value, 0, 500).'...';
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}

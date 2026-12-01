<?php

namespace App\Jobs;

use App\Helpers\IpFingerprintHelper;
use App\Models\System\PublicVisitLog;
use App\Services\Analitics\VisitorEnrichmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class TrackPublicVisitJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $requestedSlug,
        public readonly string $resolvedSlug,
        public readonly string $ipAddress,
        public readonly string $userAgent,
        public readonly ?string $referer = null,
        public readonly bool $isBot = false,
        public readonly int $riskScore = 0,
        public readonly int $statusCode = 200,
        public readonly array $enrichment = [],
    ) {}

    public function handle(VisitorEnrichmentService $enrichmentService): void
    {
        $parsedUa = $enrichmentService->parseUserAgent($this->userAgent);
        $enrichment = $this->enrichment;

        PublicVisitLog::query()->create([
            'page_slug' => $this->requestedSlug,
            'resolved_slug' => $this->resolvedSlug,
            'ip_address' => $this->ipAddress,
            'ip_hash' => IpFingerprintHelper::hashIp($this->ipAddress),
            'session_id' => $enrichment['session_id'] ?? null,
            'user_id' => $enrichment['user_id'] ?? null,
            'user_agent' => $this->userAgent !== '' ? $this->userAgent : null,
            'referer' => $this->referer,
            'device_type' => $enrichment['device_type'] ?? $parsedUa['device_type'],
            'browser' => $enrichment['browser'] ?? $parsedUa['browser'],
            'os' => $enrichment['os'] ?? $parsedUa['os'],
            'language' => $enrichment['language'] ?? app()->getLocale(),
            'continent' => $enrichment['continent'] ?? null,
            'country_code' => $enrichment['country_code'] ?? null,
            'country_name' => $enrichment['country_name'] ?? null,
            'region_name' => $enrichment['region_name'] ?? null,
            'city' => $enrichment['city'] ?? null,
            'district' => $enrichment['district'] ?? null,
            'village' => $enrichment['village'] ?? null,
            'latitude' => $enrichment['latitude'] ?? null,
            'longitude' => $enrichment['longitude'] ?? null,
            'accuracy_meters' => $enrichment['accuracy_meters'] ?? null,
            'geo_source' => $enrichment['geo_source'] ?? 'ip_fallback',
            'geo_permission' => $enrichment['geo_permission'] ?? 'prompt',
            'timezone' => $enrichment['timezone'] ?? null,
            'screen_resolution' => $enrichment['screen_resolution'] ?? null,
            'action_name' => 'page_view',
            'duration_ms' => 0,
            'is_bot' => $this->isBot,
            'is_blocked' => false,
            'block_reason' => null,
            'risk_score' => $this->riskScore,
            'status_code' => $this->statusCode,
            'visited_at' => now(),
        ]);
    }
}

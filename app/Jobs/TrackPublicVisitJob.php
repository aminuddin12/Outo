<?php

namespace App\Jobs;

use App\Helpers\IpFingerprintHelper;
use App\Models\System\PublicVisitLog;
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
    ) {}

    public function handle(): void
    {
        PublicVisitLog::query()->create([
            'page_slug' => $this->requestedSlug,
            'resolved_slug' => $this->resolvedSlug,
            'ip_address' => $this->ipAddress,
            'ip_hash' => IpFingerprintHelper::hashIp($this->ipAddress),
            'user_agent' => $this->userAgent !== '' ? $this->userAgent : null,
            'referer' => $this->referer,
            'is_bot' => $this->isBot,
            'is_blocked' => false,
            'block_reason' => null,
            'risk_score' => $this->riskScore,
            'status_code' => $this->statusCode,
            'visited_at' => now(),
        ]);
    }
}

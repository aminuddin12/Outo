<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PublicPageViewed
{
    use Dispatchable, SerializesModels;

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
}

<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SuspiciousTrafficDetected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $ipAddress,
        public readonly string $reason,
        public readonly string $userAgent,
        public readonly string $path,
        public readonly int $riskScore,
        public readonly bool $autoBanned = false,
    ) {}
}

<?php

namespace App\Support;

use App\Models\System\ApiPlatform;

class IssuedApiPlatformCredential
{
    public function __construct(
        public readonly ApiPlatform $platform,
        public readonly string $secretKey,
    ) {}
}

<?php

namespace App\Http\Resources;

use App\Models\System\ApiPlatform;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiPlatformResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $platform = $this->resource;
        assert($platform instanceof ApiPlatform);

        return [
            'id' => $platform->id,
            'identifier' => $platform->identifier,
            'name' => $platform->name,
            'public_key' => $platform->public_key,
            'scopes' => $platform->scopes,
            'rate_limit_per_minute' => $platform->rate_limit_per_minute,
            'secret_version' => $platform->secret_version,
            'expires_at' => $this->formatTimestamp($platform->getAttribute('expires_at')),
            'last_used_at' => $this->formatTimestamp($platform->getAttribute('last_used_at')),
            'rotated_at' => $this->formatTimestamp($platform->getAttribute('rotated_at')),
            'revoked_at' => $this->formatTimestamp($platform->getAttribute('revoked_at')),
            'created_at' => $this->formatTimestamp($platform->getAttribute('created_at')),
            'is_active' => $platform->revoked_at === null
                && ! $this->isExpired($platform->getAttribute('expires_at')),
        ];
    }

    private function formatTimestamp(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toISOString();
        }

        if (is_string($value)) {
            return CarbonImmutable::parse($value)->toISOString();
        }

        return null;
    }

    private function isExpired(mixed $value): bool
    {
        if ($value instanceof CarbonInterface) {
            return $value->isPast();
        }

        return is_string($value) && CarbonImmutable::parse($value)->isPast();
    }
}

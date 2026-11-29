<?php

namespace App\Http\Resources;

use App\Models\System\BlockedIp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlockedIpResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $blockedIp = $this->resource;
        assert($blockedIp instanceof BlockedIp);

        return [
            'id' => $blockedIp->id,
            'ip_address' => $blockedIp->ip_address,
            'reason' => $blockedIp->reason,
            'user_agent' => $blockedIp->user_agent,
            'hit_count' => $blockedIp->hit_count,
            'is_permanent' => $blockedIp->is_permanent,
            'is_active' => $blockedIp->isCurrentlyBlocked(),
            'blocked_until' => $blockedIp->blocked_until?->toISOString(),
            'last_seen_at' => $blockedIp->last_seen_at?->toISOString(),
            'created_at' => $blockedIp->created_at?->toISOString(),
        ];
    }
}

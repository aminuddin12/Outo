<?php

namespace App\Http\Resources;

use App\Models\System\PublicVisitLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicVisitLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $visitLog = $this->resource;
        assert($visitLog instanceof PublicVisitLog);

        return [
            'id' => $visitLog->id,
            'page_slug' => $visitLog->page_slug,
            'resolved_slug' => $visitLog->resolved_slug,
            'ip_hash' => $visitLog->ip_hash,
            'user_agent' => $visitLog->user_agent,
            'referer' => $visitLog->referer,
            'is_bot' => $visitLog->is_bot,
            'is_blocked' => $visitLog->is_blocked,
            'block_reason' => $visitLog->block_reason,
            'risk_score' => $visitLog->risk_score,
            'status_code' => $visitLog->status_code,
            'visited_at' => $visitLog->visited_at?->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Resources\Cms;

use App\Models\Cms\Backlink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BacklinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $backlink = $this->resource;
        assert($backlink instanceof Backlink);

        return [
            'id' => $backlink->getKey(),
            'source_url' => $backlink->source_url,
            'target_url' => $backlink->target_url,
            'anchor_text' => $backlink->anchor_text,
            'status' => $backlink->status,
            'clicks' => $backlink->clicks,
            'last_checked_at' => $backlink->last_checked_at?->toISOString(),
            'created_by' => $backlink->created_by,
            'creator' => $backlink->creator?->only(['id', 'name', 'email']),
            'created_at' => $backlink->created_at?->toISOString(),
            'updated_at' => $backlink->updated_at?->toISOString(),
            'deleted_at' => $backlink->deleted_at?->toISOString(),
        ];
    }
}

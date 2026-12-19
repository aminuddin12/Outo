<?php

namespace App\Http\Resources;

use App\Models\Cms\CmsPresentationProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CmsPresentationProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->resource;
        assert($profile instanceof CmsPresentationProfile);

        return [
            'id' => $profile->id,
            'profile_key' => $profile->profile_key,
            'name' => $profile->name,
            'scope' => $profile->scope,
            'default_values' => $profile->default_values,
            'is_active' => $profile->is_active,
            'active_revision' => $profile->activeRevision?->revision_number,
            'draft_revision' => $profile->draftRevision?->revision_number,
            'schema_version' => $profile->activeRevision?->schema_version,
            'snapshot' => $profile->activeRevision?->snapshot,
            'checksum' => $profile->activeRevision?->checksum,
            'assignments' => $profile->relationLoaded('assignments')
                ? $profile->assignments->map(fn ($a) => [
                    'target_type' => $a->target_type,
                    'target_id' => $a->target_id,
                    'pinned_revision' => $a->pinnedRevision?->revision_number,
                ])->values()->all()
                : [],
            'created_at' => $profile->created_at?->toISOString(),
            'updated_at' => $profile->updated_at?->toISOString(),
        ];
    }
}

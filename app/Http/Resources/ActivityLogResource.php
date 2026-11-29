<?php

namespace App\Http\Resources;

use App\Models\System\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $activity = $this->resource;
        assert($activity instanceof ActivityLog);

        return [
            'id' => $activity->id,
            'log_name' => $activity->log_name,
            'description' => $activity->description,
            'event' => $activity->event,
            'subject_type' => $activity->subject_type,
            'subject_id' => $activity->subject_id,
            'causer_type' => $activity->causer_type,
            'causer_id' => $activity->causer_id,
            'attribute_changes' => $activity->attribute_changes,
            'created_at' => $activity->created_at?->toISOString(),
        ];
    }
}

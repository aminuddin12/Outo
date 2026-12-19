<?php

namespace App\Http\Resources\Cms;

use App\Models\Cms\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class FormSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $submission = $this->resource;
        assert($submission instanceof FormSubmission);

        return [
            'id' => $submission->getKey(),
            'submission_token' => $submission->submission_token,
            'field_data' => $submission->field_data,
            'ip_hash' => $submission->ip_hash,
            'consent_version' => $submission->consent_version,
            'consent_given_at' => $submission->consent_given_at ? Carbon::parse($submission->consent_given_at)->toISOString() : null,
            'status' => $submission->status,
            'submitted_at' => $submission->submitted_at ? Carbon::parse($submission->submitted_at)->toISOString() : null,
            'purge_at' => $submission->purge_at ? Carbon::parse($submission->purge_at)->toISOString() : null,
            'media' => $submission->relationLoaded('media')
                ? $submission->media->map(fn ($m) => [
                    'id' => $m->id,
                    'uuid' => $m->uuid,
                    'file_name' => $m->file_name,
                    'mime_type' => $m->mime_type,
                    'size' => $m->size,
                    'url' => $m->getUrl(),
                ])->values()->all()
                : [],
        ];
    }
}

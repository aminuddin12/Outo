<?php

namespace App\Http\Resources;

use App\Models\Cms\CmsDeletionArchive;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CmsDeletionArchiveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $archive = $this->resource;
        assert($archive instanceof CmsDeletionArchive);

        return [
            'id' => $archive->id,
            'deletion_group' => $archive->deletion_group,
            'resource_type' => $archive->resource_type,
            'resource_id' => $archive->resource_id,
            'resource_slug' => $archive->resource_slug,
            'status' => $archive->status,
            'checksum' => $archive->checksum,
            'expires_at' => $this->formatTimestamp($archive->getAttribute('expires_at')),
            'verified_at' => $this->formatTimestamp($archive->getAttribute('verified_at')),
            'restored_at' => $this->formatTimestamp($archive->getAttribute('restored_at')),
            'created_at' => $this->formatTimestamp($archive->getAttribute('created_at')),
            'downloadable' => in_array($archive->status, [CmsDeletionArchive::STATUS_VERIFIED, CmsDeletionArchive::STATUS_RESTORED], true)
                && $archive->archive_path !== null
                && $this->isFutureTimestamp($archive->getAttribute('expires_at')),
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

    private function isFutureTimestamp(mixed $value): bool
    {
        if ($value instanceof CarbonInterface) {
            return $value->isFuture();
        }

        return is_string($value) && CarbonImmutable::parse($value)->isFuture();
    }
}

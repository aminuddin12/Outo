<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $media = $this->resource;
        assert($media instanceof Media);

        $thumbUrl = $media->hasGeneratedConversion('thumb')
            ? $media->getUrl('thumb')
            : $media->getUrl();

        $optimizedUrl = $media->hasGeneratedConversion('optimized')
            ? $media->getUrl('optimized')
            : $media->getUrl();

        return [
            'id' => $media->id,
            'uuid' => $media->uuid,
            'model_type' => $media->model_type,
            'model_id' => $media->model_id,
            'collection_name' => $media->collection_name,
            'name' => $media->name,
            'file_name' => $media->file_name,
            'mime_type' => $media->mime_type,
            'size' => $media->size,
            'url' => $media->getUrl(),
            'thumb_url' => $thumbUrl,
            'optimized_url' => $optimizedUrl,
            'custom_properties' => $media->custom_properties,
            'created_at' => $media->created_at?->toISOString(),
        ];
    }
}

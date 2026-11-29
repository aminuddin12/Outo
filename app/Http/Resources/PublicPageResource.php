<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $page = $this->resource;
        assert(is_array($page));

        return [
            'slug' => $page['slug'],
            'title' => $page['title'],
            'description' => $page['description'],
            'sections' => $page['sections'],
        ];
    }
}

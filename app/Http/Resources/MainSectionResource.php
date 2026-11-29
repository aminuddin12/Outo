<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MainSectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $section = $this->resource;
        assert(is_array($section));

        return [
            'slug' => $section['slug'],
            'title' => $section['title'],
            'description' => $section['description'],
            'href' => $section['href'],
            'badge' => $section['badge'],
            'layoutVariant' => $section['layoutVariant'],
            'systemBanners' => $section['systemBanners'] ?? [],
            'highlights' => $section['highlights'],
            'chart' => $section['chart'],
            'table' => $section['table'],
            'cards' => $section['cards'],
            'dataSources' => $section['dataSources'] ?? null,
        ];
    }
}

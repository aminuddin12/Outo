<?php

namespace App\Http\Resources\Analitics;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnaliticsSectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = is_array($this->resource) ? $this->resource : [];

        return [
            'slug' => (string) ($data['slug'] ?? 'cms-reports'),
            'title' => (string) ($data['title'] ?? 'Analitics'),
            'description' => (string) ($data['description'] ?? ''),
            'href' => (string) ($data['href'] ?? '/analitics/cms-reports'),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CmsModuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $module = $this->resource;
        assert(is_array($module));

        return [
            'slug' => $module['slug'],
            'title' => $module['title'],
            'description' => $module['description'],
            'href' => $module['href'],
            'primaryActionLabel' => $module['primaryActionLabel'],
            'summaryCards' => $module['summaryCards'],
            'workspace' => $module['workspace'],
        ];
    }
}

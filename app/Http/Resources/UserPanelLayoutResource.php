<?php

namespace App\Http\Resources;

use App\Models\User\UserPanelLayout;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserPanelLayoutResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $layout = $this->resource;
        assert($layout instanceof UserPanelLayout);

        return [
            'section_slug' => $layout->section_slug,
            'layout_mode' => $layout->layout_mode,
            'columns' => $layout->columns,
            'density' => $layout->density,
            'widgets' => $layout->widgets ?? [],
            'is_customized' => $layout->exists,
            'updated_at' => $layout->updated_at?->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\System\NavigationItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NavigationItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $item = $this->resource;
        assert($item instanceof NavigationItem);

        return [
            'title' => $item->title,
            'href' => $item->href,
            'iconName' => $item->icon,
            'isExternal' => $item->is_external,
        ];
    }
}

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

        $children = $item->relationLoaded('children')
            ? $item->children
                ->map(fn (NavigationItem $child): array => self::make($child)->resolve($request))
                ->values()
                ->all()
            : [];

        return [
            'title' => $item->title,
            'href' => $item->href,
            'iconName' => $item->icon,
            'isExternal' => $item->is_external,
            'children' => $children,
        ];
    }
}

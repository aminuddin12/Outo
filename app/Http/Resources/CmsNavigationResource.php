<?php

namespace App\Http\Resources;

use App\Models\Cms\CmsNavigation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CmsNavigationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $navigation = $this->resource;
        assert($navigation instanceof CmsNavigation);

        return [
            'id' => $navigation->id,
            'name' => $navigation->name,
            'slug' => $navigation->slug,
            'scope' => $navigation->scope,
            'brand_name' => $navigation->brand_name,
            'tagline' => $navigation->tagline,
            'logo_url' => $navigation->logo_url,
            'nav_items' => $navigation->nav_items ?? [],
            'cta_actions' => $navigation->cta_actions ?? [],
            'footer_columns' => $navigation->footer_columns ?? [],
            'copyright_text' => $navigation->copyright_text,
            'style_variant' => $navigation->style_variant,
            'is_default' => $navigation->is_default,
            'is_active' => $navigation->is_active,
            'assigned_pages_count' => ($navigation->header_pages_count ?? 0) + ($navigation->footer_pages_count ?? 0),
            'updated_at' => $navigation->updated_at?->toISOString(),
        ];
    }
}

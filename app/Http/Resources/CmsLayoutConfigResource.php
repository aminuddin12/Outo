<?php

namespace App\Http\Resources;

use App\Models\Cms\CmsLayoutConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CmsLayoutConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $config = $this->resource;
        assert($config instanceof CmsLayoutConfig);

        return [
            'id' => $config->id,
            'module_key' => $config->module_key,
            'kpi_columns_mobile' => $config->kpi_columns_mobile,
            'kpi_columns_desktop' => $config->kpi_columns_desktop,
            'density' => $config->density,
            'surface_variant' => $config->surface_variant,
            'show_tabs' => $config->show_tabs,
            'default_view_mode' => $config->default_view_mode,
            'visible_kpis' => $config->visible_kpis ?? [],
            'visible_columns' => $config->visible_columns ?? [],
            'public_rhythm' => $config->public_rhythm,
            'updated_by' => $config->updated_by,
            'updated_at' => $config->updated_at?->toISOString(),
        ];
    }
}

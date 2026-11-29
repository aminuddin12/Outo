<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\System\UpdateCmsLayoutConfigRequest;
use App\Http\Resources\CmsLayoutConfigResource;
use App\Models\Cms\CmsLayoutConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CmsLayoutConfigController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasRole('superadmin') || $user->can('cms.layout.manage')), 403);

        return CmsLayoutConfigResource::collection(
            CmsLayoutConfig::query()->orderBy('id')->get(),
        );
    }

    public function update(UpdateCmsLayoutConfigRequest $request, string $moduleKey): JsonResponse
    {
        $config = CmsLayoutConfig::query()->firstOrCreate(
            ['module_key' => $moduleKey],
            [
                'kpi_columns_mobile' => 2,
                'kpi_columns_desktop' => 4,
                'density' => 'comfortable',
                'surface_variant' => 'elevated',
                'show_tabs' => $moduleKey !== 'sections' && $moduleKey !== 'navigation',
                'default_view_mode' => $moduleKey === 'sections' || $moduleKey === 'navigation' ? 'builder' : 'table',
                'visible_kpis' => ['slot-1', 'slot-2', 'slot-3', 'slot-4'],
                'visible_columns' => [],
                'public_rhythm' => 'default',
            ],
        );

        $config->fill($request->validated());
        $config->updated_by = $request->user()?->id;
        $config->save();

        return CmsLayoutConfigResource::make($config->refresh())->response();
    }
}

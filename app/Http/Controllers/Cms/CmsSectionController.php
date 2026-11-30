<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Resources\CmsModuleResource;
use App\Services\Cms\CmsWorkspaceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CmsSectionController extends Controller
{
    public function __construct(
        private readonly CmsWorkspaceService $cmsWorkspaceService,
    ) {}

    public function show(Request $request, string $module): Response
    {
        $payload = $this->cmsWorkspaceService->buildModule($module, $request);

        if ($payload === null) {
            abort(404);
        }

        return Inertia::render('cms/main', [
            'module' => CmsModuleResource::make($payload['module'])->resolve($request),
            'layoutConfig' => $payload['layoutConfig'],
            'kpis' => $payload['kpis'],
            'pages' => $payload['pages'],
            'sections' => $payload['sections'],
            'navigations' => $payload['navigations'],
            'media' => $payload['media'],
            'adSlots' => $payload['adSlots'],
            'tags' => $payload['tags'],
            'locales' => $payload['locales'],
            'pageInsights' => $payload['pageInsights'],
            'pageTracker' => $payload['pageTracker'],
        ]);
    }
}

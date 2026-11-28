<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Resources\CmsModuleResource;
use App\Services\CmsWireframeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CmsSectionController extends Controller
{
    public function __construct(
        private readonly CmsWireframeService $cmsWireframeService,
    ) {}

    public function show(Request $request, string $module): Response
    {
        $definition = $this->cmsWireframeService->findModule($module);

        if ($definition === null) {
            abort(404);
        }

        return Inertia::render('cms/Wireframe', [
            'module' => CmsModuleResource::make($definition)->resolve($request),
        ]);
    }
}

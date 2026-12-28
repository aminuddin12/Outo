<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\StoreCmsNavigationRequest;
use App\Http\Requests\Api\v1\Cms\UpdateCmsNavigationRequest;
use App\Http\Resources\CmsNavigationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cms\CmsNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CmsNavigationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless(
            $request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $navigations = CmsNavigation::query()
            ->withCount(['headerPages', 'footerPages'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return CmsNavigationResource::collection($navigations);
    }

    public function store(StoreCmsNavigationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $navigation = DB::transaction(function () use ($data): CmsNavigation {
            if (($data['is_default'] ?? false) === true) {
                CmsNavigation::query()->update(['is_default' => false]);
            }

            return CmsNavigation::query()->create($data);
        });

        $navigation->loadCount(['headerPages', 'footerPages']);

        return CmsNavigationResource::make($navigation)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, CmsNavigation $cmsNavigation): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $cmsNavigation->loadCount(['headerPages', 'footerPages']);

        return CmsNavigationResource::make($cmsNavigation)->response();
    }

    public function update(UpdateCmsNavigationRequest $request, CmsNavigation $cmsNavigation): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($cmsNavigation, $data): void {
            if (($data['is_default'] ?? false) === true) {
                CmsNavigation::query()
                    ->whereKeyNot($cmsNavigation->id)
                    ->update(['is_default' => false]);
            }

            $cmsNavigation->update($data);
        });

        $cmsNavigation->refresh()->loadCount(['headerPages', 'footerPages']);

        return CmsNavigationResource::make($cmsNavigation)->response();
    }

    public function destroy(Request $request, CmsNavigation $cmsNavigation): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $cmsNavigation->delete();

        return ApiResponse::success(null, 'Navigation preset deleted.');
    }
}

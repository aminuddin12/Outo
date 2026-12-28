<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\StorePublicPageRequest;
use App\Http\Requests\Api\v1\Cms\UpdatePublicPageRequest;
use App\Http\Resources\PublicPageResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cms\PublicPage;
use App\Services\Cms\CmsTrashService;
use App\Services\Cms\PublicPageManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PublicPageController extends Controller
{
    public function __construct(
        private readonly PublicPageManagerService $managerService,
        private readonly CmsTrashService $trashService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $pages = QueryBuilder::for(PublicPage::class)
            ->allowedFilters(
                AllowedFilter::exact('is_published'),
                AllowedFilter::exact('is_nav_visible'),
                AllowedFilter::partial('slug'),
                AllowedFilter::partial('title'),
            )
            ->allowedSorts('id', 'slug', 'sort_order', 'updated_at')
            ->allowedIncludes('sections', 'tags', 'media', 'headerNavigation', 'footerNavigation')
            ->defaultSort('sort_order')
            ->paginate($request->integer('per_page', 15));

        return PublicPageResource::collection($pages);
    }

    public function store(StorePublicPageRequest $request): JsonResponse
    {
        $page = $this->managerService->createPage($request->validated());

        return PublicPageResource::make($page)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, PublicPage $publicPage): JsonResponse
    {
        abort_unless($request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $publicPage->load(['sections', 'tags', 'media', 'creator:id,name', 'updater:id,name', 'headerNavigation:id,name', 'footerNavigation:id,name']);

        return PublicPageResource::make($publicPage)->response();
    }

    public function update(UpdatePublicPageRequest $request, PublicPage $publicPage): JsonResponse
    {
        abort_if($publicPage->trashed(), 409, __('cms.errors.page_edit_requires_restore'));

        $page = $this->managerService->updatePage($publicPage, $request->validated());

        return PublicPageResource::make($page)->response();
    }

    public function restore(Request $request, PublicPage $publicPage): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        if ($publicPage->trashed()) {
            $publicPage = $this->trashService->restorePage($publicPage, $request->user()->id);
        }

        $publicPage->load(['sections', 'tags', 'media', 'creator:id,name', 'updater:id,name', 'headerNavigation:id,name', 'footerNavigation:id,name']);

        return PublicPageResource::make($publicPage)->response();
    }

    public function publish(Request $request, PublicPage $publicPage): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $page = $this->managerService->updatePage($publicPage, [
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ], $request->user()->id);

        return PublicPageResource::make($page)->response();
    }

    public function unpublish(Request $request, PublicPage $publicPage): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $page = $this->managerService->updatePage($publicPage, [
            'status' => 'draft',
            'is_published' => false,
        ], $request->user()->id);

        return PublicPageResource::make($page)->response();
    }

    public function schedule(Request $request, PublicPage $publicPage): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $validated = $request->validate([
            'published_at' => ['required', 'date', 'after:now'],
        ]);

        $page = $this->managerService->updatePage($publicPage, [
            'status' => 'scheduled',
            'is_published' => false,
            'published_at' => $validated['published_at'],
        ], $request->user()->id);

        return PublicPageResource::make($page)->response();
    }

    public function destroy(Request $request, PublicPage $publicPage): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $this->trashService->deletePage($publicPage, $request->user()->id);

        return ApiResponse::success(null, 'Public page deleted.');
    }
}

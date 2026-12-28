<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\StoreAdSlotRequest;
use App\Http\Requests\Api\v1\Cms\UpdateAdSlotRequest;
use App\Http\Resources\PublicAdSlotResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cms\PublicAdSlot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PublicAdSlotController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless(
            $request->user()?->can('cms.ads')
                || $request->user()?->can('cms.view')
                || $request->user()?->hasRole('admin'),
            403,
        );

        $slots = QueryBuilder::for(PublicAdSlot::class)
            ->allowedFilters(
                AllowedFilter::exact('placement'),
                AllowedFilter::exact('page_slug'),
                AllowedFilter::exact('is_active'),
                AllowedFilter::partial('name'),
            )
            ->allowedSorts('id', 'priority', 'impressions_count', 'clicks_count', 'updated_at')
            ->defaultSort('priority')
            ->paginate($request->integer('per_page', 15));

        return PublicAdSlotResource::collection($slots);
    }

    public function store(StoreAdSlotRequest $request): JsonResponse
    {
        $slot = PublicAdSlot::query()->create($request->validated());

        return PublicAdSlotResource::make($slot)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, PublicAdSlot $adSlot): JsonResponse
    {
        abort_unless($request->user()?->can('cms.ads') || $request->user()?->hasRole('admin'), 403);

        return PublicAdSlotResource::make($adSlot)->response();
    }

    public function update(UpdateAdSlotRequest $request, PublicAdSlot $adSlot): JsonResponse
    {
        $adSlot->update($request->validated());

        return PublicAdSlotResource::make($adSlot->refresh())->response();
    }

    public function destroy(Request $request, PublicAdSlot $adSlot): JsonResponse
    {
        abort_unless($request->user()?->can('cms.ads') || $request->user()?->hasRole('admin'), 403);

        $adSlot->delete();

        return ApiResponse::success(null, 'Ad slot deleted.');
    }
}

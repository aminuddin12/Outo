<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\StoreBacklinkRequest;
use App\Http\Resources\Cms\BacklinkResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cms\Backlink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BacklinkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('cms.backlinks.read');

        $query = Backlink::query()->orderBy('created_at', 'desc');

        if ($request->has('status')) {
            $query->where('status', $request->string('status'));
        }

        $backlinks = $query->paginate($request->integer('per_page', 25));

        return ApiResponse::success([
            'data' => BacklinkResource::collection($backlinks->items()),
            'meta' => [
                'current_page' => $backlinks->currentPage(),
                'per_page' => $backlinks->perPage(),
                'total' => $backlinks->total(),
                'last_page' => $backlinks->lastPage(),
            ],
        ]);
    }

    public function store(StoreBacklinkRequest $request): JsonResponse
    {
        Gate::authorize('cms.backlinks.manage');

        $backlink = Backlink::query()->create($request->validated());

        return ApiResponse::created(
            BacklinkResource::make($backlink)->resolve($request),
            'Backlink created.',
        );
    }

    public function show(Request $request, Backlink $backlink): JsonResponse
    {
        Gate::authorize('cms.backlinks.read');

        return ApiResponse::success(
            BacklinkResource::make($backlink)->resolve($request),
        );
    }

    public function update(StoreBacklinkRequest $request, Backlink $backlink): JsonResponse
    {
        Gate::authorize('cms.backlinks.manage');

        $backlink->update($request->validated());

        return ApiResponse::success(
            BacklinkResource::make($backlink->fresh())->resolve($request),
            'Backlink updated.',
        );
    }

    public function destroy(Request $request, Backlink $backlink): JsonResponse
    {
        Gate::authorize('cms.backlinks.manage');

        $backlink->delete();

        return ApiResponse::success(null, 'Backlink deleted.');
    }
}

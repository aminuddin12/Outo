<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\StoreBacklinkRequest;
use App\Http\Resources\Cms\BacklinkResource;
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

        return response()->json([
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

        return response()->json([
            'message' => 'Backlink created.',
            'data' => BacklinkResource::make($backlink)->resolve($request),
        ], 201);
    }

    public function show(Request $request, Backlink $backlink): JsonResponse
    {
        Gate::authorize('cms.backlinks.read');

        return response()->json([
            'data' => BacklinkResource::make($backlink)->resolve($request),
        ]);
    }

    public function update(StoreBacklinkRequest $request, Backlink $backlink): JsonResponse
    {
        Gate::authorize('cms.backlinks.manage');

        $backlink->update($request->validated());

        return response()->json([
            'message' => 'Backlink updated.',
            'data' => BacklinkResource::make($backlink->fresh())->resolve($request),
        ]);
    }

    public function destroy(Request $request, Backlink $backlink): JsonResponse
    {
        Gate::authorize('cms.backlinks.manage');

        $backlink->delete();

        return response()->json([
            'message' => 'Backlink deleted.',
        ]);
    }
}

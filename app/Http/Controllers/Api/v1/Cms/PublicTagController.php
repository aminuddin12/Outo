<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Tags\Tag;

class PublicTagController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $tags = Tag::query()
            ->ordered()
            ->get()
            ->map(fn (Tag $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
                'type' => $tag->type,
            ])
            ->values();

        return ApiResponse::success($tags);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
        ]);

        $tag = Tag::findOrCreate($validated['name'], $validated['type'] ?? null);

        return ApiResponse::created([
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'type' => $tag->type,
        ]);
    }

    public function show(Request $request, Tag $tag): JsonResponse
    {
        abort_unless($request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        return ApiResponse::success([
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'type' => $tag->type,
        ]);
    }

    public function update(Request $request, Tag $tag): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
        ]);

        if (isset($validated['name'])) {
            $tag->setTranslation('name', app()->getLocale(), $validated['name']);
        }
        if (array_key_exists('type', $validated)) {
            $tag->type = $validated['type'];
        }
        $tag->save();

        return ApiResponse::success([
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'type' => $tag->type,
        ]);
    }

    public function destroy(Request $request, Tag $tag): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $tag->delete();

        return ApiResponse::success(null, 'Tag deleted.');
    }
}

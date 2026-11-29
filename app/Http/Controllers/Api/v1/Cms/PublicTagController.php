<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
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

        return response()->json([
            'data' => $tags,
        ]);
    }

    public function destroy(Request $request, Tag $tag): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']), 403);

        $tag->delete();

        return response()->json([
            'message' => 'Tag deleted.',
        ]);
    }
}

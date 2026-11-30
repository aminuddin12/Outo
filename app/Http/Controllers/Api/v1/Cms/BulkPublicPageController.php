<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\BulkPublicPageRequest;
use App\Models\Cms\PublicPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class BulkPublicPageController extends Controller
{
    public function __invoke(BulkPublicPageRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $ids = $validated['ids'];
        $action = $validated['action'];
        $actorId = Auth::id();

        $affected = match ($action) {
            'publish' => PublicPage::query()->whereIn('id', $ids)->update([
                'status' => 'published',
                'is_published' => true,
                'published_at' => now(),
                'updated_by' => $actorId,
            ]),
            'unpublish', 'draft' => PublicPage::query()->whereIn('id', $ids)->update([
                'status' => 'draft',
                'is_published' => false,
                'updated_by' => $actorId,
            ]),
            'need_review' => PublicPage::query()->whereIn('id', $ids)->update([
                'status' => 'need_review',
                'is_published' => false,
                'updated_by' => $actorId,
            ]),
            'assign_navigation' => PublicPage::query()->whereIn('id', $ids)->update([
                'header_navigation_id' => $validated['header_navigation_id'] ?? null,
                'footer_navigation_id' => $validated['footer_navigation_id'] ?? null,
                'updated_by' => $actorId,
            ]),
            'delete' => PublicPage::query()->whereIn('id', $ids)->delete(),
            'restore' => PublicPage::withTrashed()->whereIn('id', $ids)->restore(),
        };

        return response()->json([
            'message' => 'Bulk operation completed.',
            'affected' => $affected,
        ]);
    }
}

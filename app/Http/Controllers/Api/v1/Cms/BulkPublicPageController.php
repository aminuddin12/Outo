<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\BulkPublicPageRequest;
use App\Models\Cms\PublicPage;
use Illuminate\Http\JsonResponse;

class BulkPublicPageController extends Controller
{
    public function __invoke(BulkPublicPageRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $ids = $validated['ids'];
        $action = $validated['action'];

        $affected = match ($action) {
            'publish' => PublicPage::query()->whereIn('id', $ids)->update([
                'is_published' => true,
                'published_at' => now(),
            ]),
            'unpublish' => PublicPage::query()->whereIn('id', $ids)->update([
                'is_published' => false,
            ]),
            'assign_navigation' => PublicPage::query()->whereIn('id', $ids)->update([
                'header_navigation_id' => $validated['header_navigation_id'] ?? null,
                'footer_navigation_id' => $validated['footer_navigation_id'] ?? null,
            ]),
            'delete' => PublicPage::query()->whereIn('id', $ids)->delete(),
        };

        return response()->json([
            'message' => 'Bulk operation completed.',
            'affected' => $affected,
        ]);
    }
}

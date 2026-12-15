<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\BulkPublicPageRequest;
use App\Models\Cms\PublicPage;
use App\Services\Cms\CmsTrashService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

class BulkPublicPageController extends Controller
{
    public function __invoke(BulkPublicPageRequest $request, CmsTrashService $trashService): JsonResponse
    {
        $validated = $request->validated();
        $ids = array_map('intval', $validated['ids']);
        $action = (string) $validated['action'];
        $authenticatedUserId = Auth::id();
        $actorId = $authenticatedUserId === null ? null : (int) $authenticatedUserId;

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
            'delete' => $this->deletePages($actorId, $trashService, ...$ids),
            'restore' => $this->restorePages($actorId, $trashService, ...$ids),
            default => throw new LogicException('Validated CMS bulk action was not handled.'),
        };

        return response()->json([
            'message' => 'Bulk operation completed.',
            'affected' => $affected,
        ]);
    }

    private function deletePages(?int $actorId, CmsTrashService $trashService, int ...$ids): int
    {
        return DB::transaction(function () use ($ids, $actorId, $trashService): int {
            $affected = 0;

            PublicPage::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->chunkById(100, function ($pages) use ($actorId, $trashService, &$affected): void {
                    foreach ($pages as $page) {
                        $trashService->deletePage($page, $actorId);
                        $affected++;
                    }
                });

            return $affected;
        });
    }

    private function restorePages(?int $actorId, CmsTrashService $trashService, int ...$ids): int
    {
        return DB::transaction(function () use ($ids, $actorId, $trashService): int {
            $affected = 0;

            PublicPage::withTrashed()
                ->onlyTrashed()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->chunkById(100, function ($pages) use ($actorId, $trashService, &$affected): void {
                    foreach ($pages as $page) {
                        $trashService->restorePage($page, $actorId);
                        $affected++;
                    }
                });

            return $affected;
        });
    }
}

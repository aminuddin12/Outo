<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Events\PublicPagePublishStateChanged;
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
        $ids = array_values(array_map('intval', $validated['ids']));
        $action = (string) $validated['action'];
        $authenticatedUserId = Auth::id();
        $actorId = $authenticatedUserId === null ? null : (int) $authenticatedUserId;

        $affected = match ($action) {
            'publish' => $this->updatePublishState($ids, 'published', true, $actorId),
            'unpublish', 'draft' => $this->updatePublishState($ids, 'draft', false, $actorId),
            'need_review' => $this->updatePublishState($ids, 'need_review', false, $actorId),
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

    /** @param list<int> $ids */
    private function updatePublishState(array $ids, string $status, bool $isPublished, ?int $actorId): int
    {
        return DB::transaction(function () use ($ids, $status, $isPublished, $actorId): int {
            $changedPageIds = PublicPage::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get(['id', 'is_published'])
                ->filter(fn (PublicPage $page): bool => (bool) $page->is_published !== $isPublished)
                ->map(fn (PublicPage $page): int => (int) $page->getKey())
                ->values()
                ->all();

            $pageData = [
                'status' => $status,
                'is_published' => $isPublished,
                'updated_by' => $actorId,
            ];

            if ($isPublished) {
                $pageData['published_at'] = now();
            }

            $affected = PublicPage::query()->whereIn('id', $ids)->update($pageData);

            if ($changedPageIds !== []) {
                PublicPagePublishStateChanged::dispatch(array_values($changedPageIds), $isPublished, $actorId);
            }

            return $affected;
        });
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

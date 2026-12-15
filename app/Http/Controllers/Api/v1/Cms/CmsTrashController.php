<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\ManageCmsTrashRequest;
use App\Http\Resources\CmsDeletionArchiveResource;
use App\Http\Resources\PublicPageResource;
use App\Models\Cms\CmsDeletionArchive;
use App\Models\Cms\PublicPage;
use App\Services\Cms\CmsPageArchiveService;
use App\Services\Cms\CmsTrashService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CmsTrashController extends Controller
{
    public function __construct(
        private readonly CmsTrashService $trashService,
        private readonly CmsPageArchiveService $archiveService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeTrashAccess($request);

        $pages = PublicPage::onlyTrashed()
            ->with(['sections', 'tags', 'media', 'deletionArchive'])
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100));

        return PublicPageResource::collection($pages);
    }

    public function archives(Request $request): AnonymousResourceCollection
    {
        $this->authorizeTrashAccess($request);

        $archives = CmsDeletionArchive::query()
            ->where('resource_type', 'public_page')
            ->latest('id')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100));

        return CmsDeletionArchiveResource::collection($archives);
    }

    public function restorePage(ManageCmsTrashRequest $request, PublicPage $publicPage): JsonResponse
    {
        $actorId = $request->user()?->id;
        abort_if($actorId === null, 403);
        $page = $this->trashService->restorePage($publicPage, $actorId);

        return PublicPageResource::make($page->load(['sections', 'tags', 'media', 'deletionArchive']))->response();
    }

    public function restoreArchive(ManageCmsTrashRequest $request, CmsDeletionArchive $archive): JsonResponse
    {
        $actorId = $request->user()?->id;
        abort_if($actorId === null, 403);
        $page = $this->archiveService->restorePageArchive($archive, $actorId);

        return PublicPageResource::make($page)->response()->setStatusCode(201);
    }

    public function retryArchive(ManageCmsTrashRequest $request, CmsDeletionArchive $archive): JsonResponse
    {
        $updatedArchive = $this->trashService->retryArchive($archive);

        return CmsDeletionArchiveResource::make($updatedArchive)->response()->setStatusCode(202);
    }

    public function downloadArchive(Request $request, CmsDeletionArchive $archive): StreamedResponse
    {
        $this->authorizeTrashAccess($request);

        if (! $this->archiveService->archiveIsAvailable($archive)) {
            throw new NotFoundHttpException(__('cms.errors.archive_unavailable'));
        }

        return Storage::disk($archive->archive_disk)->download(
            (string) $archive->archive_path,
            'cms-page-deletion-'.$archive->deletion_group.'.zip',
            ['Content-Type' => 'application/zip'],
        );
    }

    private function authorizeTrashAccess(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user !== null && (
                $user->hasRole('superadmin')
                || $user->can('cms.retention.manage')
                || $user->can('cms.manage')
            ),
            403,
        );
    }
}

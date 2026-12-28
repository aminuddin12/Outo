<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\ExportBackupRequest;
use App\Http\Requests\Api\v1\Cms\RestoreBackupRequest;
use App\Http\Resources\PublicPageResource;
use App\Http\Responses\ApiResponse;
use App\Services\Cms\PageBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

class PageBackupController extends Controller
{
    public function __construct(
        private readonly PageBackupService $backupService,
    ) {}

    public function export(ExportBackupRequest $request): JsonResponse
    {
        $ids = $request->validated('ids');
        $payload = $this->backupService->exportBackup($request, is_array($ids) ? $ids : null);

        return ApiResponse::success($payload)
            ->header('Content-Disposition', 'attachment; filename="cms-pages-backup.json"');
    }

    public function restore(RestoreBackupRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $pagesPayload = $validated['pages'] ?? [];

        if ($pagesPayload === [] && $request->hasFile('file')) {
            $file = $request->file('file');
            assert($file instanceof UploadedFile);
            $decoded = json_decode((string) file_get_contents($file->getRealPath()), true);

            if (is_array($decoded)) {
                $pagesPayload = is_array($decoded['pages'] ?? null) ? $decoded['pages'] : $decoded;
            }
        }

        $authenticatedUserId = Auth::id();
        $actorId = $authenticatedUserId === null ? null : (int) $authenticatedUserId;
        $restored = $this->backupService->restoreBackup(
            is_array($pagesPayload) ? $pagesPayload : [],
            $validated['selected_slugs'] ?? null,
            $actorId,
        );

        return ApiResponse::success([
            'restored_count' => count($restored),
            'data' => PublicPageResource::collection($restored)->resolve($request),
        ], 'Pages restored successfully.');
    }
}

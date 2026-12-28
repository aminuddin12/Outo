<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Jobs\RunSystemBackupJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('system.backup') || $request->user()?->hasRole('admin'), 403);

        $diskName = (string) (config('backup.backup.destination.disks')[0] ?? 'local');
        $backupFolder = (string) config('backup.backup.name', 'laravel-backup');
        $disk = Storage::disk($diskName);

        $files = $disk->exists($backupFolder)
            ? collect($disk->files($backupFolder))
                ->map(fn (string $path): array => [
                    'path' => $path,
                    'size' => $disk->size($path),
                    'last_modified' => $disk->lastModified($path),
                ])
                ->values()
                ->all()
            : [];

        return ApiResponse::success($files);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('system.backup') || $request->user()?->hasRole('admin'), 403);

        $onlyDatabase = $request->boolean('only_db', true);
        RunSystemBackupJob::dispatch($onlyDatabase, $request->user()?->email);

        return ApiResponse::success(
            ['only_db' => $onlyDatabase],
            'Backup job queued.',
            202,
        );
    }
}

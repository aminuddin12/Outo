<?php

namespace App\Jobs\Cms;

use App\Models\Cms\CmsDeletionArchive;
use App\Services\Cms\CmsPageArchiveService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class BuildCmsPageDeletionArchive implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public readonly int $archiveId) {}

    public function middleware(): array
    {
        return [new WithoutOverlapping('cms-page-archive-'.$this->archiveId)];
    }

    public function handle(CmsPageArchiveService $archiveService): void
    {
        $archive = CmsDeletionArchive::query()->find($this->archiveId);

        if ($archive === null || $archive->status !== CmsDeletionArchive::STATUS_PENDING) {
            return;
        }

        $archiveService->buildPageArchive($archive);
    }

    public function failed(?Throwable $exception): void
    {
        CmsDeletionArchive::query()
            ->whereKey($this->archiveId)
            ->where('status', CmsDeletionArchive::STATUS_PENDING)
            ->update([
                'status' => CmsDeletionArchive::STATUS_FAILED,
                'failure_reason' => 'archive_build_failed',
                'updated_at' => now(),
            ]);

        if ($exception !== null) {
            report($exception);
        }
    }
}

<?php

namespace App\Console\Commands\Cms;

use App\Models\Cms\PublicPage;
use App\Services\Cms\CmsTrashService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('cms:purge-expired-page-trash {--pretend : Report eligible records without purging them}')]
#[Description('Archive and permanently purge expired CMS pages')]
class PurgeExpiredCmsPageTrash extends Command
{
    public function handle(CmsTrashService $trashService): int
    {
        if ($this->option('pretend')) {
            $duePages = PublicPage::onlyTrashed()
                ->whereNotNull('purge_at')
                ->where('purge_at', '<=', now());
            $dueCount = (clone $duePages)->count();
            $readyCount = (clone $duePages)
                ->whereHas('deletionArchive', function (Builder $query): void {
                    $query
                        ->where('status', 'verified')
                        ->whereNotNull('checksum')
                        ->whereNotNull('archive_path')
                        ->where('expires_at', '>', now());
                })
                ->count();

            $this->info('Would purge '.$readyCount.' verified CMS page archive(s); '.($dueCount - $readyCount).' page(s) are blocked.');

            return self::SUCCESS;
        }

        PublicPage::onlyTrashed()
            ->whereNull('trash_archive_id')
            ->orderBy('id')
            ->chunkById(100, function ($pages) use ($trashService): void {
                foreach ($pages as $page) {
                    $trashService->registerLegacyDeletedPage($page);
                }
            });

        $purged = 0;

        PublicPage::onlyTrashed()
            ->whereNotNull('purge_at')
            ->where('purge_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($pages) use ($trashService, &$purged): void {
                foreach ($pages as $page) {
                    if ($trashService->purgePage($page)) {
                        $purged++;
                    }
                }
            });

        $this->info('Permanently purged '.$purged.' CMS page(s).');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands\Cms;

use App\Models\Cms\CmsDeletionArchive;
use App\Models\Cms\PublicPage;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('cms:cleanup-expired-page-archives {--pretend : Report eligible archives without deleting files}')]
#[Description('Expire archived CMS page deletion files')]
class CleanupExpiredCmsPageArchives extends Command
{
    private const CLEANUP_CLAIM_LEASE_MINUTES = 30;

    public function handle(): int
    {
        $expired = 0;
        $failed = 0;
        $eligibleArchives = CmsDeletionArchive::query()
            ->where('resource_type', 'public_page')
            ->whereIn('status', [
                CmsDeletionArchive::STATUS_VERIFIED,
                CmsDeletionArchive::STATUS_RESTORED,
                CmsDeletionArchive::STATUS_FAILED,
                CmsDeletionArchive::STATUS_CANCELLED,
                CmsDeletionArchive::STATUS_CLEANUP_PENDING,
            ])
            ->whereNotNull('archive_path')
            ->where('expires_at', '<=', now())
            ->whereNotIn('id', PublicPage::onlyTrashed()
                ->whereNotNull('trash_archive_id')
                ->select('trash_archive_id'))
            ->orderBy('id');

        if ($this->option('pretend')) {
            $claimableCount = (clone $eligibleArchives)
                ->where('status', '!=', CmsDeletionArchive::STATUS_CLEANUP_PENDING)
                ->count();
            $staleClaims = (clone $eligibleArchives)
                ->where('status', CmsDeletionArchive::STATUS_CLEANUP_PENDING)
                ->where('updated_at', '<=', now()->subMinutes(self::CLEANUP_CLAIM_LEASE_MINUTES))
                ->count();

            $this->info('Would expire '.($claimableCount + $staleClaims).' CMS page archive(s).');

            return self::SUCCESS;
        }

        $eligibleArchives->chunkById(100, function ($archives) use (&$expired, &$failed): void {
            foreach ($archives as $archive) {
                try {
                    if ($this->expireArchive((int) $archive->id)) {
                        $expired++;
                    }
                } catch (Throwable) {
                    $failed++;
                    Log::warning('CMS page archive cleanup failed.', [
                        'archive_id' => $archive->id,
                    ]);
                }
            }
        });

        $this->info('Expired '.$expired.' CMS page archive(s); '.$failed.' cleanup attempt(s) failed.');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function expireArchive(int $archiveId): bool
    {
        $archive = DB::transaction(function () use ($archiveId): ?CmsDeletionArchive {
            $lockedArchive = CmsDeletionArchive::query()
                ->lockForUpdate()
                ->whereKey($archiveId)
                ->first();

            if (
                $lockedArchive === null
                || $lockedArchive->resource_type !== 'public_page'
                || ! in_array($lockedArchive->status, [
                    CmsDeletionArchive::STATUS_VERIFIED,
                    CmsDeletionArchive::STATUS_RESTORED,
                    CmsDeletionArchive::STATUS_FAILED,
                    CmsDeletionArchive::STATUS_CANCELLED,
                    CmsDeletionArchive::STATUS_CLEANUP_PENDING,
                ], true)
                || $lockedArchive->archive_path === null
                || $lockedArchive->expires_at === null
                || CarbonImmutable::parse($lockedArchive->getAttribute('expires_at'))->isFuture()
            ) {
                return null;
            }

            $isReferencedByTrashedPage = PublicPage::onlyTrashed()
                ->where('trash_archive_id', $lockedArchive->id)
                ->exists();

            if ($isReferencedByTrashedPage) {
                return null;
            }

            if ($lockedArchive->status === CmsDeletionArchive::STATUS_CLEANUP_PENDING) {
                $cleanupStartedAt = $lockedArchive->getAttribute('updated_at');

                if (
                    $cleanupStartedAt === null
                    || CarbonImmutable::parse($cleanupStartedAt)
                        ->isAfter(now()->subMinutes(self::CLEANUP_CLAIM_LEASE_MINUTES))
                ) {
                    return null;
                }
            }

            $lockedArchive->status = CmsDeletionArchive::STATUS_CLEANUP_PENDING;
            $lockedArchive->failure_reason = null;
            $lockedArchive->save();

            return $lockedArchive;
        });

        if ($archive === null || $archive->archive_path === null) {
            return false;
        }

        $archivePath = $archive->archive_path;
        $disk = Storage::disk($archive->archive_disk);

        if ($disk->exists($archivePath) && ! $disk->delete($archivePath)) {
            throw new \RuntimeException('The expired CMS page archive could not be deleted.');
        }

        if ($disk->exists($archivePath)) {
            throw new \RuntimeException('The expired CMS page archive is still present on its disk.');
        }

        return DB::transaction(function () use ($archive, $archivePath): bool {
            $lockedArchive = CmsDeletionArchive::query()
                ->lockForUpdate()
                ->whereKey($archive->id)
                ->first();

            if (
                $lockedArchive === null
                || $lockedArchive->status !== CmsDeletionArchive::STATUS_CLEANUP_PENDING
                || $lockedArchive->archive_path !== $archivePath
                || $lockedArchive->expires_at === null
                || CarbonImmutable::parse($lockedArchive->getAttribute('expires_at'))->isFuture()
                || PublicPage::onlyTrashed()->where('trash_archive_id', $lockedArchive->id)->exists()
            ) {
                return false;
            }

            $lockedArchive->update([
                'status' => CmsDeletionArchive::STATUS_EXPIRED,
                'archive_path' => null,
                'checksum' => null,
                'failure_reason' => null,
            ]);

            return true;
        });
    }
}

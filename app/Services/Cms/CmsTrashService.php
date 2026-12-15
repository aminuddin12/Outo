<?php

namespace App\Services\Cms;

use App\Jobs\Cms\BuildCmsPageDeletionArchive;
use App\Models\Cms\CmsDeletionArchive;
use App\Models\Cms\PublicPage;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class CmsTrashService
{
    public function __construct(
        private readonly CmsDataRetentionService $retentionService,
    ) {}

    public function deletePage(PublicPage $page, ?int $actorId): PublicPage
    {
        return DB::transaction(function () use ($page, $actorId): PublicPage {
            $lockedPage = PublicPage::withTrashed()
                ->lockForUpdate()
                ->whereKey($page->getKey())
                ->firstOrFail();

            if ($lockedPage->trashed()) {
                return $lockedPage;
            }

            $deletedAt = CarbonImmutable::now('UTC');
            $archive = CmsDeletionArchive::query()->create([
                'deletion_group' => (string) Str::uuid(),
                'resource_type' => 'public_page',
                'resource_id' => $lockedPage->id,
                'resource_slug' => $lockedPage->slug,
                'actor_id' => $actorId,
                'status' => CmsDeletionArchive::STATUS_PENDING,
                'archive_disk' => (string) config('cms.trash_archive_disk'),
                'expires_at' => $this->retentionService->archiveExpiresAt($deletedAt),
            ]);

            $lockedPage->purge_at = $this->retentionService->purgeAt($deletedAt);
            $lockedPage->trash_archive_id = $archive->id;

            if ($actorId !== null && $actorId > 0) {
                $lockedPage->setAttribute('updated_by', $actorId);
            }

            $lockedPage->save();
            $lockedPage->delete();

            $this->dispatchArchiveAfterCommit($archive->id);

            return $lockedPage->refresh();
        });
    }

    public function restorePage(PublicPage $page, ?int $actorId): PublicPage
    {
        return DB::transaction(function () use ($page, $actorId): PublicPage {
            $lockedPage = PublicPage::withTrashed()
                ->lockForUpdate()
                ->whereKey($page->getKey())
                ->firstOrFail();

            if (! $lockedPage->trashed()) {
                return $lockedPage;
            }

            $archive = CmsDeletionArchive::query()
                ->whereKey($lockedPage->trash_archive_id)
                ->lockForUpdate()
                ->first();

            $lockedPage->purge_at = null;
            $lockedPage->trash_archive_id = null;

            if ($actorId !== null && $actorId > 0) {
                $lockedPage->setAttribute('updated_by', $actorId);
            }

            $lockedPage->save();
            $lockedPage->restore();

            if ($archive !== null) {
                $archive->update([
                    'status' => $archive->status === CmsDeletionArchive::STATUS_VERIFIED
                        ? CmsDeletionArchive::STATUS_RESTORED
                        : CmsDeletionArchive::STATUS_CANCELLED,
                    'restored_at' => CarbonImmutable::now('UTC'),
                    'restored_resource_id' => $lockedPage->id,
                ]);
            }

            return $lockedPage->refresh();
        });
    }

    public function registerLegacyDeletedPage(PublicPage $page): void
    {
        DB::transaction(function () use ($page): void {
            $lockedPage = PublicPage::withTrashed()
                ->lockForUpdate()
                ->whereKey($page->getKey())
                ->first();

            if ($lockedPage === null || ! $lockedPage->trashed() || $lockedPage->trash_archive_id !== null) {
                return;
            }

            $archiveCreatedAt = CarbonImmutable::now('UTC');
            $archive = CmsDeletionArchive::query()->create([
                'deletion_group' => (string) Str::uuid(),
                'resource_type' => 'public_page',
                'resource_id' => $lockedPage->id,
                'resource_slug' => $lockedPage->slug,
                'status' => CmsDeletionArchive::STATUS_PENDING,
                'archive_disk' => (string) config('cms.trash_archive_disk'),
                'expires_at' => $this->retentionService->archiveExpiresAt($archiveCreatedAt),
            ]);

            $lockedPage->purge_at ??= $this->retentionService->purgeAt($archiveCreatedAt);
            $lockedPage->trash_archive_id = $archive->id;
            $lockedPage->save();

            $this->dispatchArchiveAfterCommit($archive->id);
        });
    }

    public function purgePage(PublicPage $page): bool
    {
        $archiveCandidate = CmsDeletionArchive::query()
            ->whereKey($page->trash_archive_id)
            ->first();

        if (! $this->hasValidArchiveChecksum($archiveCandidate)) {
            if ($archiveCandidate?->status === CmsDeletionArchive::STATUS_VERIFIED) {
                $archiveCandidate->update([
                    'status' => CmsDeletionArchive::STATUS_FAILED,
                    'failure_reason' => 'archive_checksum_invalid',
                ]);
            }

            return false;
        }

        return DB::transaction(function () use ($page, $archiveCandidate): bool {
            $lockedPage = PublicPage::withTrashed()
                ->lockForUpdate()
                ->whereKey($page->getKey())
                ->first();

            if (
                $lockedPage === null
                || ! $lockedPage->trashed()
                || $lockedPage->purge_at === null
                || $this->isFutureTimestamp($lockedPage->getAttribute('purge_at'))
            ) {
                return false;
            }

            $archive = CmsDeletionArchive::query()
                ->whereKey($lockedPage->trash_archive_id)
                ->lockForUpdate()
                ->first();

            if (! $this->isVerifiedArchiveAvailable($archive)) {
                return false;
            }

            if (
                $archiveCandidate === null
                || $archive === null
                || $archive->id !== $archiveCandidate->id
                || ! hash_equals((string) $archiveCandidate->checksum, (string) $archive->checksum)
            ) {
                return false;
            }

            DB::table('taggables')
                ->where('taggable_type', PublicPage::class)
                ->where('taggable_id', $lockedPage->id)
                ->delete();

            $lockedPage->forceDelete();

            return true;
        });
    }

    public function retryArchive(CmsDeletionArchive $archive): CmsDeletionArchive
    {
        return DB::transaction(function () use ($archive): CmsDeletionArchive {
            $lockedArchive = CmsDeletionArchive::query()
                ->lockForUpdate()
                ->whereKey($archive->getKey())
                ->firstOrFail();

            if ($lockedArchive->resource_type !== 'public_page' || $lockedArchive->status !== CmsDeletionArchive::STATUS_FAILED) {
                throw new ConflictHttpException(__('cms.errors.only_failed_archives_retry'));
            }

            $page = PublicPage::withTrashed()
                ->lockForUpdate()
                ->whereKey($lockedArchive->resource_id)
                ->first();

            if ($page === null || ! $page->trashed() || $page->trash_archive_id !== $lockedArchive->id) {
                throw new ConflictHttpException(__('cms.errors.deleted_page_unavailable'));
            }

            $lockedArchive->update([
                'status' => CmsDeletionArchive::STATUS_PENDING,
                'failure_reason' => null,
            ]);

            $this->dispatchArchiveAfterCommit($lockedArchive->id);

            return $lockedArchive->refresh();
        });
    }

    public function isRestorableArchive(?CmsDeletionArchive $archive): bool
    {
        return $archive !== null
            && in_array($archive->status, [CmsDeletionArchive::STATUS_VERIFIED, CmsDeletionArchive::STATUS_RESTORED], true)
            && $this->isFutureTimestamp($archive->getAttribute('expires_at'))
            && $archive->archive_path !== null
            && Storage::disk($archive->archive_disk)->exists($archive->archive_path);
    }

    private function isVerifiedArchiveAvailable(?CmsDeletionArchive $archive): bool
    {
        return $archive !== null
            && $archive->status === CmsDeletionArchive::STATUS_VERIFIED
            && $archive->checksum !== null
            && $this->isFutureTimestamp($archive->getAttribute('expires_at'))
            && $archive->archive_path !== null
            && Storage::disk($archive->archive_disk)->exists($archive->archive_path);
    }

    private function hasValidArchiveChecksum(?CmsDeletionArchive $archive): bool
    {
        if (
            $archive === null
            || $archive->status !== CmsDeletionArchive::STATUS_VERIFIED
            || $archive->checksum === null
            || $archive->archive_path === null
            || ! Storage::disk($archive->archive_disk)->exists($archive->archive_path)
        ) {
            return false;
        }

        $path = Storage::disk($archive->archive_disk)->path($archive->archive_path);
        $actualChecksum = hash_file('sha256', $path);

        return is_string($actualChecksum) && hash_equals($archive->checksum, $actualChecksum);
    }

    private function isFutureTimestamp(mixed $value): bool
    {
        if ($value instanceof CarbonInterface) {
            return $value->isFuture();
        }

        return is_string($value) && CarbonImmutable::parse($value)->isFuture();
    }

    private function dispatchArchiveAfterCommit(int $archiveId): void
    {
        DB::afterCommit(function () use ($archiveId): void {
            try {
                BuildCmsPageDeletionArchive::dispatch($archiveId);
            } catch (Throwable $exception) {
                CmsDeletionArchive::query()
                    ->whereKey($archiveId)
                    ->where('status', CmsDeletionArchive::STATUS_PENDING)
                    ->update([
                        'status' => CmsDeletionArchive::STATUS_FAILED,
                        'failure_reason' => 'archive_dispatch_failed',
                        'updated_at' => now(),
                    ]);

                report($exception);
            }
        });
    }
}

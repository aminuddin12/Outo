<?php

namespace App\Services\Cms;

use App\Models\Cms\CmsDeletionArchive;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Tags\Tag;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use ZipArchive;

class CmsPageArchiveService
{
    private const TRANSLATABLE_FIELDS = [
        'title',
        'description',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_title',
        'og_description',
    ];

    public function __construct(
        private readonly PublicPageManagerService $pageManager,
        private readonly CmsTrashService $trashService,
    ) {}

    public function buildPageArchive(CmsDeletionArchive $archive): void
    {
        if ($archive->resource_type !== 'public_page' || $archive->status !== CmsDeletionArchive::STATUS_PENDING) {
            return;
        }

        $password = config('cms.trash_archive_password');

        if (! is_string($password) || mb_strlen($password) < 32) {
            throw new \RuntimeException('CMS trash archive encryption is not configured.');
        }

        if (! defined('ZipArchive::EM_AES_256')) {
            throw new \RuntimeException('AES-256 ZIP encryption is unavailable.');
        }

        $page = PublicPage::withTrashed()
            ->with(['sections', 'tags', 'media'])
            ->findOrFail($archive->resource_id);

        if (! $page->trashed()) {
            throw new ConflictHttpException('Only deleted pages can be archived.');
        }

        $snapshot = $this->snapshotPage($page);
        $temporaryArchivePath = tempnam(sys_get_temp_dir(), 'cms-trash-archive-');

        if ($temporaryArchivePath === false) {
            throw new \RuntimeException('A temporary archive file could not be created.');
        }

        $temporaryMediaPaths = [];
        $zip = new ZipArchive;

        try {
            if ($zip->open($temporaryArchivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('The CMS trash archive could not be opened.');
            }

            if (! $zip->setPassword($password)) {
                throw new \RuntimeException('The CMS trash archive password could not be applied.');
            }

            $manifest = [
                'schema_version' => 1,
                'resource_type' => 'public_page',
                'resource_id' => $page->id,
                'deletion_group' => $archive->deletion_group,
                'created_at' => now()->utc()->toISOString(),
            ];

            $this->addEncryptedString($zip, 'manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            $this->addEncryptedString($zip, 'page.json', json_encode($snapshot, JSON_THROW_ON_ERROR));

            foreach ($page->media as $media) {
                $entryPath = 'media/'.$media->id.'.bin';
                $temporaryMediaPath = $this->copyMediaToTemporaryFile($media);
                $temporaryMediaPaths[] = $temporaryMediaPath;

                if (! $zip->addFile($temporaryMediaPath, $entryPath)) {
                    throw new \RuntimeException('A CMS page media file could not be added to its archive.');
                }

                if (! $zip->setEncryptionName($entryPath, ZipArchive::EM_AES_256)) {
                    throw new \RuntimeException('A CMS page media file could not be encrypted.');
                }
            }

            if (! $zip->close()) {
                throw new \RuntimeException('The CMS trash archive could not be finalized.');
            }

            $this->verifyTemporaryArchive($temporaryArchivePath, $password);

            $disk = (string) config('cms.trash_archive_disk');
            $archivePath = 'pages/'.$archive->deletion_group.'.zip';
            $stream = fopen($temporaryArchivePath, 'rb');

            if ($stream === false) {
                throw new \RuntimeException('The CMS trash archive could not be read for storage.');
            }

            try {
                Storage::disk($disk)->put($archivePath, $stream);
            } finally {
                fclose($stream);
            }

            $storedPath = Storage::disk($disk)->path($archivePath);
            $checksum = hash_file('sha256', $storedPath);

            if (! is_string($checksum)) {
                Storage::disk($disk)->delete($archivePath);
                throw new \RuntimeException('The stored CMS trash archive could not be checksummed.');
            }

            $archiveWasVerified = DB::transaction(function () use ($archive, $disk, $archivePath, $checksum): bool {
                $lockedArchive = CmsDeletionArchive::query()
                    ->lockForUpdate()
                    ->find($archive->id);
                $lockedPage = PublicPage::withTrashed()
                    ->lockForUpdate()
                    ->find($archive->resource_id);

                if (
                    $lockedArchive === null
                    || $lockedArchive->status !== CmsDeletionArchive::STATUS_PENDING
                    || $lockedPage === null
                    || ! $lockedPage->trashed()
                    || $lockedPage->trash_archive_id !== $lockedArchive->id
                ) {
                    return false;
                }

                $lockedArchive->update([
                    'archive_disk' => $disk,
                    'archive_path' => $archivePath,
                    'checksum' => $checksum,
                    'status' => CmsDeletionArchive::STATUS_VERIFIED,
                    'failure_reason' => null,
                    'verified_at' => now()->utc(),
                ]);

                return true;
            });

            if (! $archiveWasVerified) {
                Storage::disk($disk)->delete($archivePath);
            }
        } finally {
            if ($zip->status !== ZipArchive::ER_OK) {
                $zip->close();
            }

            foreach ($temporaryMediaPaths as $temporaryMediaPath) {
                if (is_file($temporaryMediaPath)) {
                    unlink($temporaryMediaPath);
                }
            }

            if (is_file($temporaryArchivePath)) {
                unlink($temporaryArchivePath);
            }
        }
    }

    public function restorePageArchive(CmsDeletionArchive $archive, int $actorId): PublicPage
    {
        if ($archive->resource_type !== 'public_page' || ! $this->trashService->isRestorableArchive($archive)) {
            throw new NotFoundHttpException(__('cms.errors.archive_unavailable'));
        }

        $archivePath = Storage::disk($archive->archive_disk)->path((string) $archive->archive_path);
        $actualChecksum = hash_file('sha256', $archivePath);

        if (! is_string($actualChecksum) || ! hash_equals((string) $archive->checksum, $actualChecksum)) {
            throw new ConflictHttpException(__('cms.errors.archive_checksum_invalid'));
        }

        $password = config('cms.trash_archive_password');

        if (! is_string($password) || $password === '') {
            throw new ConflictHttpException(__('cms.errors.archive_password_missing'));
        }

        $zip = new ZipArchive;

        if ($zip->open($archivePath) !== true || ! $zip->setPassword($password)) {
            throw new ConflictHttpException(__('cms.errors.archive_open_failed'));
        }

        $temporaryMediaPaths = [];
        $restoredPage = null;

        try {
            $manifest = $this->readJsonEntry($zip, 'manifest.json');
            $snapshot = $this->readJsonEntry($zip, 'page.json');

            if (
                ($manifest['resource_type'] ?? null) !== 'public_page'
                || ($manifest['deletion_group'] ?? null) !== $archive->deletion_group
                || (int) ($manifest['resource_id'] ?? 0) !== $archive->resource_id
            ) {
                throw new ConflictHttpException(__('cms.errors.archive_manifest_mismatch'));
            }

            $existing = PublicPage::withTrashed()->find($archive->resource_id);

            if ($existing instanceof PublicPage) {
                if ($existing->trashed() && $existing->trash_archive_id === $archive->id) {
                    return $this->trashService->restorePage($existing, $actorId);
                }

                throw new ConflictHttpException(__('cms.errors.original_page_id_in_use'));
            }

            $attributes = $snapshot['attributes'] ?? [];
            $translations = $snapshot['translations'] ?? [];
            $slug = $attributes['slug'] ?? null;

            if (! is_string($slug) || PublicPage::withTrashed()->where('slug', $slug)->exists()) {
                throw new ConflictHttpException(__('cms.errors.page_slug_in_use'));
            }

            $pageData = Arr::only($attributes, [
                'slug',
                'meta_title',
                'meta_description',
                'meta_keywords',
                'canonical_url',
                'robots',
                'og_image',
                'structured_data',
                'tracking_config',
                'is_published',
                'status',
                'is_nav_visible',
                'sort_order',
                'header_navigation_id',
                'footer_navigation_id',
                'published_at',
            ]);
            $requestedStatus = is_string($pageData['status'] ?? null) ? $pageData['status'] : 'draft';
            $restoreStatus = in_array($requestedStatus, ['published', 'need_review', 'draft'], true)
                ? $requestedStatus
                : (($pageData['is_published'] ?? false) ? 'published' : 'draft');
            $restoreIsPublished = $restoreStatus === 'published' && (bool) ($pageData['is_published'] ?? false);
            $restorePublishedAt = $restoreIsPublished ? ($pageData['published_at'] ?? now()->utc()) : null;
            $pageData['status'] = 'draft';
            $pageData['is_published'] = false;
            $pageData['published_at'] = null;

            foreach (self::TRANSLATABLE_FIELDS as $field) {
                $localeMap = is_array($translations[$field] ?? null) ? $translations[$field] : [];
                $resolvedValue = $localeMap[app()->getLocale()]
                    ?? $localeMap[config('app.fallback_locale')]
                    ?? reset($localeMap);

                if (! is_string($resolvedValue)) {
                    throw new ConflictHttpException(__('cms.errors.missing_translation'));
                }

                $pageData[$field] = $resolvedValue;
            }

            $pageData['translations'] = $translations;
            $pageData['tags'] = $snapshot['tags'] ?? [];
            $pageData['sections'] = $snapshot['sections'] ?? [];
            $page = $this->pageManager->createPage($pageData, $actorId);
            $restoredPage = $page;

            foreach ($snapshot['media'] ?? [] as $media) {
                if (! is_array($media) || ! is_string($media['entry_path'] ?? null)) {
                    throw new ConflictHttpException(__('cms.errors.invalid_media_metadata'));
                }

                $temporaryMediaPath = $this->extractEntryToTemporaryFile($zip, $media['entry_path']);
                $temporaryMediaPaths[] = $temporaryMediaPath;
                $disk = is_string($media['disk'] ?? null) ? $media['disk'] : null;
                $collection = is_string($media['collection_name'] ?? null) ? $media['collection_name'] : 'gallery';

                $page->addMedia($temporaryMediaPath)
                    ->usingName((string) ($media['name'] ?? $media['file_name'] ?? 'Restored media'))
                    ->usingFileName((string) ($media['file_name'] ?? 'restored-media.bin'))
                    ->withProperties(is_array($media['custom_properties'] ?? null) ? $media['custom_properties'] : [])
                    ->toMediaCollection($collection, $disk);
            }

            $page->update([
                'status' => $restoreStatus,
                'is_published' => $restoreIsPublished,
                'published_at' => $restorePublishedAt,
            ]);

            $archive->update([
                'status' => CmsDeletionArchive::STATUS_RESTORED,
                'restored_at' => now()->utc(),
                'restored_resource_id' => $page->id,
            ]);

            return $page->refresh()->load(['sections', 'tags', 'media']);
        } catch (Throwable $exception) {
            if ($restoredPage instanceof PublicPage) {
                try {
                    DB::transaction(function () use ($restoredPage): void {
                        $restoredPage->forceDelete();
                    });
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        } finally {
            $zip->close();

            foreach ($temporaryMediaPaths as $temporaryMediaPath) {
                if (is_file($temporaryMediaPath)) {
                    unlink($temporaryMediaPath);
                }
            }
        }
    }

    private function snapshotPage(PublicPage $page): array
    {
        $attributes = Arr::only($page->getAttributes(), [
            'slug',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'canonical_url',
            'robots',
            'og_image',
            'structured_data',
            'tracking_config',
            'is_published',
            'status',
            'is_nav_visible',
            'sort_order',
            'header_navigation_id',
            'footer_navigation_id',
            'published_at',
        ]);
        $attributes['structured_data'] = $page->structured_data;
        $attributes['tracking_config'] = $page->tracking_config;

        $translations = [];

        foreach (self::TRANSLATABLE_FIELDS as $field) {
            $translations[$field] = $page->getTranslations($field);
        }

        $sections = [];

        foreach ($page->sections as $section) {
            if (! $section instanceof PublicSection) {
                continue;
            }

            $sections[] = [
                'section_key' => $section->section_key,
                'type' => $section->type,
                'payload' => $section->payload,
                'translations' => $section->translations,
                'sort_order' => $section->sort_order,
                'is_active' => $section->is_active,
            ];
        }

        $tags = [];

        foreach ($page->tags as $tag) {
            if (! $tag instanceof Tag) {
                continue;
            }

            $tags[] = (string) $tag->getTranslation('name', app()->getLocale(), false);
        }

        $media = $page->media->map(fn (Media $item): array => [
            'entry_path' => 'media/'.$item->id.'.bin',
            'collection_name' => $item->collection_name,
            'name' => $item->name,
            'file_name' => $item->file_name,
            'mime_type' => $item->mime_type,
            'disk' => $item->disk,
            'custom_properties' => $item->custom_properties,
        ])->values()->all();

        return [
            'schema_version' => 1,
            'attributes' => $attributes,
            'translations' => $translations,
            'sections' => $sections,
            'tags' => $tags,
            'media' => $media,
        ];
    }

    private function addEncryptedString(ZipArchive $zip, string $entryPath, string $contents): void
    {
        if (! $zip->addFromString($entryPath, $contents)) {
            throw new \RuntimeException('A CMS page archive entry could not be added.');
        }

        if (! $zip->setEncryptionName($entryPath, ZipArchive::EM_AES_256)) {
            throw new \RuntimeException('A CMS page archive entry could not be encrypted.');
        }
    }

    private function copyMediaToTemporaryFile(Media $media): string
    {
        $source = Storage::disk($media->disk)->readStream($media->getPathRelativeToRoot());
        $temporaryPath = tempnam(sys_get_temp_dir(), 'cms-trash-media-');

        if (! is_resource($source) || $temporaryPath === false) {
            if (is_resource($source)) {
                fclose($source);
            }

            throw new \RuntimeException('A CMS page media file could not be read.');
        }

        $destination = fopen($temporaryPath, 'wb');

        if ($destination === false) {
            fclose($source);
            throw new \RuntimeException('A temporary CMS page media file could not be opened.');
        }

        try {
            $copiedBytes = stream_copy_to_stream($source, $destination);
        } finally {
            fclose($source);
            fclose($destination);
        }

        if (! is_int($copiedBytes) || $copiedBytes === 0) {
            unlink($temporaryPath);
            throw new \RuntimeException('A CMS page media file could not be copied.');
        }

        return $temporaryPath;
    }

    private function verifyTemporaryArchive(string $archivePath, string $password): void
    {
        $zip = new ZipArchive;

        if ($zip->open($archivePath) !== true || ! $zip->setPassword($password)) {
            throw new \RuntimeException('The CMS trash archive failed its open check.');
        }

        try {
            $manifest = $zip->getFromName('manifest.json');

            if (! is_string($manifest) || ! is_array(json_decode($manifest, true))) {
                throw new \RuntimeException('The CMS trash archive failed its manifest check.');
            }
        } finally {
            $zip->close();
        }
    }

    private function readJsonEntry(ZipArchive $zip, string $entryPath): array
    {
        $json = $zip->getFromName($entryPath);

        if (! is_string($json)) {
            throw new ConflictHttpException(__('cms.errors.missing_archive_entry'));
        }

        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            throw new ConflictHttpException(__('cms.errors.malformed_archive_entry'));
        }

        return $decoded;
    }

    private function extractEntryToTemporaryFile(ZipArchive $zip, string $entryPath): string
    {
        $source = $zip->getStream($entryPath);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'cms-restore-media-');

        if (! is_resource($source) || $temporaryPath === false) {
            if (is_resource($source)) {
                fclose($source);
            }

            throw new ConflictHttpException(__('cms.errors.archived_media_open_failed'));
        }

        $destination = fopen($temporaryPath, 'wb');

        if ($destination === false) {
            fclose($source);
            throw new ConflictHttpException(__('cms.errors.temporary_media_open_failed'));
        }

        try {
            $copiedBytes = stream_copy_to_stream($source, $destination);
        } finally {
            fclose($source);
            fclose($destination);
        }

        if (! is_int($copiedBytes) || $copiedBytes === 0) {
            unlink($temporaryPath);
            throw new ConflictHttpException(__('cms.errors.empty_archive_media'));
        }

        return $temporaryPath;
    }

    public function archiveIsAvailable(CmsDeletionArchive $archive): bool
    {
        if (
            ! in_array($archive->status, [CmsDeletionArchive::STATUS_VERIFIED, CmsDeletionArchive::STATUS_RESTORED], true)
            || ! $this->isFutureTimestamp($archive->getAttribute('expires_at'))
            || $archive->archive_path === null
            || $archive->checksum === null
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
}

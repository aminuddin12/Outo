<?php

use App\Http\Controllers\Api\v1\Cms\AdSlotTranslationController;
use App\Http\Controllers\Api\v1\Cms\BacklinkController;
use App\Http\Controllers\Api\v1\Cms\BulkPublicPageController;
use App\Http\Controllers\Api\v1\Cms\CmsNavigationController;
use App\Http\Controllers\Api\v1\Cms\CmsTrashController;
use App\Http\Controllers\Api\v1\Cms\FormController;
use App\Http\Controllers\Api\v1\Cms\FormSubmissionController;
use App\Http\Controllers\Api\v1\Cms\MediaController;
use App\Http\Controllers\Api\v1\Cms\PageBackupController;
use App\Http\Controllers\Api\v1\Cms\PageExcelController;
use App\Http\Controllers\Api\v1\Cms\PageTranslationController;
use App\Http\Controllers\Api\v1\Cms\PublicAdSlotController;
use App\Http\Controllers\Api\v1\Cms\PublicPageController;
use App\Http\Controllers\Api\v1\Cms\PublicSectionController;
use App\Http\Controllers\Api\v1\Cms\PublicTagController;
use App\Http\Controllers\Api\v1\System\PresentationSettingsController;
use App\Http\Middleware\TrackCmsApiAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('cms')->name('cms.')->middleware(['auth', TrackCmsApiAccess::class])->group(function (): void {
    Route::get('pages/export', [PageExcelController::class, 'export'])->name('pages.export');
    Route::post('pages/import', [PageExcelController::class, 'import'])->name('pages.import');
    Route::get('pages/backup', [PageBackupController::class, 'export'])->name('pages.backup');
    Route::post('pages/restore', [PageBackupController::class, 'restore'])->name('pages.restore');
    Route::post('pages/bulk', BulkPublicPageController::class)->name('pages.bulk');

    Route::get('trash/pages', [CmsTrashController::class, 'index'])->name('trash.pages.index');
    Route::get('trash/archives', [CmsTrashController::class, 'archives'])->name('trash.archives.index');
    Route::get('trash/archives/{archive}/download', [CmsTrashController::class, 'downloadArchive'])->name('trash.archives.download');
    Route::post('trash/archives/{archive}/restore', [CmsTrashController::class, 'restoreArchive'])->name('trash.archives.restore');
    Route::post('trash/archives/{archive}/retry', [CmsTrashController::class, 'retryArchive'])->name('trash.archives.retry');
    Route::post('trash/pages/{publicPage}/restore', [CmsTrashController::class, 'restorePage'])->withTrashed()->name('trash.pages.restore');

    Route::get('pages', [PublicPageController::class, 'index'])->name('pages.index');
    Route::post('pages', [PublicPageController::class, 'store'])->name('pages.store');
    Route::get('pages/{publicPage}', [PublicPageController::class, 'show'])->withTrashed()->name('pages.show');
    Route::patch('pages/{publicPage}', [PublicPageController::class, 'update'])->withTrashed()->name('pages.update');
    Route::post('pages/{publicPage}/publish', [PublicPageController::class, 'publish'])->name('pages.publish');
    Route::post('pages/{publicPage}/unpublish', [PublicPageController::class, 'unpublish'])->name('pages.unpublish');
    Route::post('pages/{publicPage}/schedule', [PublicPageController::class, 'schedule'])->name('pages.schedule');
    Route::post('pages/{publicPage}/restore', [PublicPageController::class, 'restore'])->withTrashed()->name('pages.restore.single');
    Route::delete('pages/{publicPage}', [PublicPageController::class, 'destroy'])->name('pages.destroy');
    Route::put('pages/{publicPage}/translations/{locale}', [PageTranslationController::class, 'update'])->name('pages.translations.update');

    Route::get('sections', [PublicSectionController::class, 'index'])->name('sections.index');
    Route::post('sections', [PublicSectionController::class, 'store'])->name('sections.store');
    Route::post('sections/reorder', [PublicSectionController::class, 'reorder'])->name('sections.reorder');
    Route::get('sections/{publicSection}', [PublicSectionController::class, 'show'])->name('sections.show');
    Route::patch('sections/{publicSection}', [PublicSectionController::class, 'update'])->name('sections.update');
    Route::delete('sections/{publicSection}', [PublicSectionController::class, 'destroy'])->name('sections.destroy');
    Route::post('sections/{publicSection}/restore', [PublicSectionController::class, 'restore'])->withTrashed()->name('sections.restore');

    Route::get('navigations', [CmsNavigationController::class, 'index'])->name('navigations.index');
    Route::post('navigations', [CmsNavigationController::class, 'store'])->name('navigations.store');
    Route::get('navigations/{cmsNavigation}', [CmsNavigationController::class, 'show'])->name('navigations.show');
    Route::patch('navigations/{cmsNavigation}', [CmsNavigationController::class, 'update'])->name('navigations.update');
    Route::delete('navigations/{cmsNavigation}', [CmsNavigationController::class, 'destroy'])->name('navigations.destroy');

    Route::get('media', [MediaController::class, 'library'])->name('media.library');
    Route::post('media', [MediaController::class, 'uploadLibrary'])->name('media.upload');
    Route::get('media/{media}', [MediaController::class, 'show'])->name('media.show');
    Route::patch('media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::get('pages/{publicPage}/media', [MediaController::class, 'index'])->name('pages.media.index');
    Route::post('pages/{publicPage}/media', [MediaController::class, 'store'])->name('pages.media.store');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    Route::get('ad-slots', [PublicAdSlotController::class, 'index'])->name('ad-slots.index');
    Route::post('ad-slots', [PublicAdSlotController::class, 'store'])->name('ad-slots.store');
    Route::get('ad-slots/{adSlot}', [PublicAdSlotController::class, 'show'])->name('ad-slots.show');
    Route::patch('ad-slots/{adSlot}', [PublicAdSlotController::class, 'update'])->name('ad-slots.update');
    Route::delete('ad-slots/{adSlot}', [PublicAdSlotController::class, 'destroy'])->name('ad-slots.destroy');
    Route::put('ad-slots/{adSlot}/translations/{locale}', [AdSlotTranslationController::class, 'update'])->name('ad-slots.translations.update');

    Route::get('tags', [PublicTagController::class, 'index'])->name('tags.index');
    Route::post('tags', [PublicTagController::class, 'store'])->name('tags.store');
    Route::get('tags/{tag}', [PublicTagController::class, 'show'])->name('tags.show');
    Route::patch('tags/{tag}', [PublicTagController::class, 'update'])->name('tags.update');
    Route::delete('tags/{tag}', [PublicTagController::class, 'destroy'])->name('tags.destroy');

    Route::get('backlinks', [BacklinkController::class, 'index'])->name('backlinks.index');
    Route::post('backlinks', [BacklinkController::class, 'store'])->name('backlinks.store');
    Route::get('backlinks/{backlink}', [BacklinkController::class, 'show'])->name('backlinks.show');
    Route::patch('backlinks/{backlink}', [BacklinkController::class, 'update'])->name('backlinks.update');
    Route::delete('backlinks/{backlink}', [BacklinkController::class, 'destroy'])->name('backlinks.destroy');

    Route::get('forms', [FormController::class, 'index'])->name('forms.index');
    Route::post('forms', [FormController::class, 'store'])->name('forms.store');
    Route::get('forms/{form}', [FormController::class, 'show'])->name('forms.show');
    Route::get('forms/{form}/schema', [FormController::class, 'schema'])->name('forms.schema');
    Route::patch('forms/{form}', [FormController::class, 'update'])->name('forms.update');
    Route::post('forms/{form}/publish', [FormController::class, 'publish'])->name('forms.publish');
    Route::post('forms/{form}/archive', [FormController::class, 'archive'])->name('forms.archive');
    Route::delete('forms/{form}', [FormController::class, 'destroy'])->name('forms.destroy');
    Route::post('forms/{form}/submissions', [FormSubmissionController::class, 'store'])->name('forms.submissions.store');
    Route::get('forms/{form}/submissions', [FormSubmissionController::class, 'index'])->name('forms.submissions.index');
    Route::get('forms/{form}/submissions/{submission}', [FormSubmissionController::class, 'show'])->name('forms.submissions.show');
    Route::post('forms/{form}/submissions/{submission}/status', [FormSubmissionController::class, 'updateStatus'])->name('forms.submissions.status');
    Route::post('forms/{form}/submissions/{submission}/redact-ip', [FormSubmissionController::class, 'redactIp'])->name('forms.submissions.redact-ip');
    Route::delete('forms/{form}/submissions/{submission}', [FormSubmissionController::class, 'destroy'])->name('forms.submissions.destroy');
    Route::get('forms/{form}/submissions/export', [FormSubmissionController::class, 'export'])->name('forms.submissions.export');
    Route::post('forms/submissions/purge-expired', [FormSubmissionController::class, 'purgeExpired'])->name('forms.submissions.purge-expired');

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('presentation/manifest', [PresentationSettingsController::class, 'manifest'])->name('presentation.manifest');
        Route::get('presentation/profiles', [PresentationSettingsController::class, 'index'])->name('presentation.profiles.index');
        Route::post('presentation/profiles', [PresentationSettingsController::class, 'store'])->name('presentation.profiles.store');
        Route::post('presentation/publish', [PresentationSettingsController::class, 'publish'])->name('presentation.publish');
    });
});

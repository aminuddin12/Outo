<?php

use App\Http\Controllers\Api\v1\System\ActivityLogController;
use App\Http\Controllers\Api\v1\System\ApiPlatformController;
use App\Http\Controllers\Api\v1\System\BackupController;
use App\Http\Controllers\Api\v1\System\CmsLayoutConfigController;
use App\Http\Controllers\Api\v1\System\DataRetentionSettingsController;
use App\Http\Controllers\Api\v1\System\LocalizationController;
use App\Http\Controllers\Api\v1\System\PresentationSettingsController;
use App\Http\Controllers\Api\v1\System\PublicSettingsController;
use App\Http\Controllers\Api\v1\System\SecurityController;
use App\Http\Controllers\Api\v1\System\SitemapController;
use App\Http\Middleware\TrackCmsApiAccess;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::prefix('system')->name('system.')->middleware('auth')->group(function (): void {
    Route::prefix('api-platforms')->name('api-platforms.')->middleware([
        TrackCmsApiAccess::class,
        PreventRequestForgery::class,
    ])->group(function (): void {
        Route::get('/', [ApiPlatformController::class, 'index'])->name('index');
        Route::post('/', [ApiPlatformController::class, 'store'])->name('store');
        Route::post('{apiPlatform}/rotate-secret', [ApiPlatformController::class, 'rotate'])->name('rotate-secret');
        Route::delete('{apiPlatform}', [ApiPlatformController::class, 'destroy'])->name('revoke');
    });

    Route::get('data-retention', [DataRetentionSettingsController::class, 'show'])->name('data-retention.show');
    Route::patch('data-retention', [DataRetentionSettingsController::class, 'update'])->name('data-retention.update');

    Route::get('public-settings', [PublicSettingsController::class, 'show'])->name('public-settings.show');
    Route::patch('public-settings', [PublicSettingsController::class, 'update'])->name('public-settings.update');

    Route::get('localization', [LocalizationController::class, 'show'])->name('localization.show');
    Route::patch('localization', [LocalizationController::class, 'update'])->name('localization.update');
    Route::get('localization/available', [LocalizationController::class, 'available'])->name('localization.available');
    Route::post('localization/sync-lang', [LocalizationController::class, 'syncLang'])->name('localization.sync');

    Route::get('security/settings', [SecurityController::class, 'settings'])->name('security.settings');
    Route::patch('security/settings', [SecurityController::class, 'updateSettings'])->name('security.settings.update');
    Route::get('security/blocked-ips', [SecurityController::class, 'blockedIps'])->name('security.blocked-ips.index');
    Route::post('security/blocked-ips', [SecurityController::class, 'blockIp'])->name('security.blocked-ips.store');
    Route::delete('security/blocked-ips/{blockedIp}', [SecurityController::class, 'unblockIp'])->name('security.blocked-ips.destroy');
    Route::get('security/visit-logs', [SecurityController::class, 'visitLogs'])->name('security.visit-logs');

    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups', [BackupController::class, 'store'])->name('backups.store');

    Route::post('sitemap/regenerate', [SitemapController::class, 'regenerate'])->name('sitemap.regenerate');

    Route::get('cms-layout', [CmsLayoutConfigController::class, 'index'])->name('cms-layout.index');
    Route::put('cms-layout/{moduleKey}', [CmsLayoutConfigController::class, 'update'])->name('cms-layout.update');

    Route::prefix('presentation')->name('presentation.')->middleware(['auth'])->group(function (): void {
        Route::get('manifest', [PresentationSettingsController::class, 'manifest'])->name('manifest');
        Route::get('profiles', [PresentationSettingsController::class, 'index'])->name('profiles.index');
        Route::post('profiles', [PresentationSettingsController::class, 'store'])->name('profiles.store');
        Route::get('profiles/{presentationProfile}', [PresentationSettingsController::class, 'show'])->name('profiles.show');
        Route::patch('profiles/{presentationProfile}', [PresentationSettingsController::class, 'update'])->name('profiles.update');
        Route::post('drafts', [PresentationSettingsController::class, 'storeDraft'])->name('drafts.store');
        Route::post('publish', [PresentationSettingsController::class, 'publish'])->name('publish');
    });
});

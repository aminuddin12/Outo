<?php

use App\Http\Controllers\Api\v1\System\ActivityLogController;
use App\Http\Controllers\Api\v1\System\BackupController;
use App\Http\Controllers\Api\v1\System\CmsLayoutConfigController;
use App\Http\Controllers\Api\v1\System\LocalizationController;
use App\Http\Controllers\Api\v1\System\PublicSettingsController;
use App\Http\Controllers\Api\v1\System\SecurityController;
use App\Http\Controllers\Api\v1\System\SitemapController;
use Illuminate\Support\Facades\Route;

Route::prefix('system')->name('system.')->middleware('auth')->group(function (): void {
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
});

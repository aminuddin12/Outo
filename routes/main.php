<?php

use App\Http\Controllers\Main\MainPanelController;
use App\Http\Controllers\Settings\CompanyProfileController;
use App\Http\Controllers\Settings\DynamicSettingsController;
use App\Http\Controllers\Settings\SiteConfigurationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth'])->group(function (): void {
    Route::redirect('main', '/main/pages')->name('main.index');
    Route::get('main/{section}', [MainPanelController::class, 'show'])
        ->whereIn('section', ['pages', 'layouts', 'modules', 'automation', 'components'])
        ->name('main.show');

    Route::get('cp-settings', [CompanyProfileController::class, 'edit'])->name('cp-settings.edit');
    Route::patch('cp-settings', [CompanyProfileController::class, 'update'])->name('cp-settings.update');

    Route::patch('cp-settings/{section}', [DynamicSettingsController::class, 'update'])->name('cp-settings.section.update');

    Route::get('cp-settings/{section}', [SiteConfigurationController::class, 'show'])
        ->whereIn('section', ['appearance', 'language', 'security', 'api', 'developer', 'third-party', 'ads-slot', 'cms-layout'])
        ->name('cp-settings.show');
});

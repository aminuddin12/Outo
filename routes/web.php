<?php

use App\Http\Controllers\Cms\CmsSectionController;
use App\Http\Controllers\Main\MainPanelController;
use App\Http\Controllers\Public\PublicPageController;
use App\Http\Controllers\Settings\CompanyProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('cms', '/cms/pages')->name('cms.index');
    Route::get('cms/{module}', [CmsSectionController::class, 'show'])
        ->whereIn('module', ['pages', 'sections', 'articles', 'services', 'media', 'taxonomies'])
        ->name('cms.show');

    Route::redirect('main', '/main/pages')->name('main.index');
    Route::get('main/{section}', [MainPanelController::class, 'show'])
        ->whereIn('section', ['pages', 'layouts', 'modules', 'automation', 'components'])
        ->name('main.show');

    Route::get('cp-settings', [CompanyProfileController::class, 'edit'])->name('cp-settings.edit');
    Route::patch('cp-settings', [CompanyProfileController::class, 'update'])->name('cp-settings.update');
});

require __DIR__.'/settings.php';

Route::get('{slug}', [PublicPageController::class, 'show'])
    ->whereIn('slug', ['services', 'articles', 'about', 'contact'])
    ->name('public.page');

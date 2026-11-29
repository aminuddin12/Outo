<?php

use App\Http\Controllers\Api\v1\Cms\AdSlotTranslationController;
use App\Http\Controllers\Api\v1\Cms\MediaController;
use App\Http\Controllers\Api\v1\Cms\PageExcelController;
use App\Http\Controllers\Api\v1\Cms\PageTranslationController;
use App\Http\Controllers\Api\v1\Cms\PublicAdSlotController;
use App\Http\Controllers\Api\v1\Cms\PublicPageController;
use App\Http\Controllers\Api\v1\Cms\PublicTagController;
use Illuminate\Support\Facades\Route;

Route::prefix('cms')->name('cms.')->middleware('auth')->group(function (): void {
    Route::get('pages/export', [PageExcelController::class, 'export'])->name('pages.export');
    Route::post('pages/import', [PageExcelController::class, 'import'])->name('pages.import');

    Route::get('pages', [PublicPageController::class, 'index'])->name('pages.index');
    Route::post('pages', [PublicPageController::class, 'store'])->name('pages.store');
    Route::get('pages/{publicPage}', [PublicPageController::class, 'show'])->name('pages.show');
    Route::patch('pages/{publicPage}', [PublicPageController::class, 'update'])->name('pages.update');
    Route::delete('pages/{publicPage}', [PublicPageController::class, 'destroy'])->name('pages.destroy');
    Route::put('pages/{publicPage}/translations/{locale}', [PageTranslationController::class, 'update'])->name('pages.translations.update');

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
    Route::delete('tags/{tag}', [PublicTagController::class, 'destroy'])->name('tags.destroy');
});

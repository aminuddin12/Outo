<?php

use App\Http\Controllers\Public\AdSlotClickController;
use App\Http\Controllers\Public\PublicPageController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Middleware\GuardPublicTraffic;
use Illuminate\Support\Facades\Route;

Route::middleware([GuardPublicTraffic::class])->group(function (): void {
    Route::get('/', [PublicPageController::class, 'home'])->name('home');

    Route::get('sitemap.xml', SitemapController::class)->name('public.sitemap');

    Route::get('ads/{adSlot}/visit', AdSlotClickController::class)->name('public.ad.visit');

    Route::prefix('{locale}')
        ->where(['locale' => '^(?!up$)[a-z]{2}(?:[_-][A-Za-z]{2,4})?$'])
        ->group(function (): void {
            Route::get('/', [PublicPageController::class, 'localizedHome'])->name('localized.home');
            Route::get('{slug}', [PublicPageController::class, 'localizedShow'])
                ->where('slug', '^[a-z0-9]+(?:-[a-z0-9]+)*$')
                ->name('localized.public.page');
        });

    Route::get('{slug}', [PublicPageController::class, 'show'])
        ->where('slug', '^(?!api$|up$|cms$|main$|analitics$|settings$|cp-settings$|dashboard$|login$|register$|logout$|forgot-password$|reset-password$|two-factor-challenge$|user$|passkeys$|storage$|telescope$|ads$|sitemap\.xml$)[a-z0-9]+(?:-[a-z0-9]+)*$')
        ->name('public.page');
});

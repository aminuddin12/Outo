<?php

use App\Http\Controllers\Api\v1\Public\PublishedContentController;
use App\Http\Middleware\GuardPublicTraffic;
use App\Http\Middleware\TrackCmsApiAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('public.')->group(function (): void {
    Route::get('pages/{slug}', [PublishedContentController::class, 'show'])
        ->middleware([TrackCmsApiAccess::class, GuardPublicTraffic::class, 'api.platform:cms.content.read'])
        ->name('pages.show');
});

<?php

use App\Http\Controllers\Cms\CmsSectionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function (): void {
    Route::redirect('cms', '/cms/pages')->name('cms.index');
    Route::get('cms/{module}', [CmsSectionController::class, 'show'])
        ->whereIn('module', ['pages', 'sections', 'navigation', 'articles', 'services', 'media', 'taxonomies'])
        ->name('cms.show');
});

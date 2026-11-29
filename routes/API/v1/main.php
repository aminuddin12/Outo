<?php

use App\Http\Controllers\Api\v1\Main\PanelLayoutController;
use App\Services\Main\PanelLayoutService;
use Illuminate\Support\Facades\Route;

Route::prefix('main')->name('main.')->middleware('auth')->group(function (): void {
    Route::get('layouts/{section}', [PanelLayoutController::class, 'show'])
        ->whereIn('section', PanelLayoutService::VALID_SECTIONS)
        ->name('layouts.show');
    Route::put('layouts/{section}', [PanelLayoutController::class, 'update'])
        ->whereIn('section', PanelLayoutService::VALID_SECTIONS)
        ->name('layouts.update');
    Route::delete('layouts/{section}', [PanelLayoutController::class, 'destroy'])
        ->whereIn('section', PanelLayoutService::VALID_SECTIONS)
        ->name('layouts.destroy');
});

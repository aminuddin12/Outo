<?php

use App\Http\Controllers\Analitics\AnaliticsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function (): void {
    Route::redirect('analitics', '/analitics/overview')->name('analitics.index');
    Route::get('analitics/{section}', [AnaliticsController::class, 'show'])
        ->whereIn('section', ['overview', 'cms-reports', 'system-reports', 'tracking-records'])
        ->name('analitics.show');
});

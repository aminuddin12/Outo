<?php

use App\Http\Controllers\Api\v1\Analitics\AnaliticsExportController;
use App\Http\Controllers\Api\v1\Analitics\AnaliticsReportController;
use App\Http\Controllers\Api\v1\Analitics\FrontendErrorController;
use Illuminate\Support\Facades\Route;

Route::prefix('analitics')->name('analitics.')->group(function (): void {
    Route::post('frontend-errors', [FrontendErrorController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('frontend-errors.store');

    Route::middleware('auth')->group(function (): void {
        Route::get('overview', [AnaliticsReportController::class, 'overview'])->name('overview');
        Route::get('cms-reports', [AnaliticsReportController::class, 'cmsReports'])->name('cms-reports');
        Route::get('system-reports', [AnaliticsReportController::class, 'systemReports'])->name('system-reports');
        Route::get('tracking-records', [AnaliticsReportController::class, 'trackingRecords'])->name('tracking-records');

        Route::get('cms-reports/export/excel', [AnaliticsExportController::class, 'cmsExcel'])->name('cms-reports.export.excel');
        Route::get('cms-reports/export/pdf', [AnaliticsExportController::class, 'cmsPdf'])->name('cms-reports.export.pdf');
        Route::get('system-reports/export/excel', [AnaliticsExportController::class, 'systemExcel'])->name('system-reports.export.excel');
        Route::get('system-reports/export/pdf', [AnaliticsExportController::class, 'systemPdf'])->name('system-reports.export.pdf');
        Route::get('tracking-records/export/excel', [AnaliticsExportController::class, 'trackingExcel'])->name('tracking-records.export.excel');
        Route::get('tracking-records/export/pdf', [AnaliticsExportController::class, 'trackingPdf'])->name('tracking-records.export.pdf');
    });
});

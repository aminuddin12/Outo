<?php

use App\Http\Controllers\Api\v1\Public\PublicFormController;
use App\Http\Controllers\Api\v1\Public\PublicFormSubmissionController;
use App\Http\Controllers\Api\v1\Public\PublicTelemetryController;
use App\Http\Middleware\GuardPublicTraffic;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    require __DIR__.'/API/v1/auth.php';
    require __DIR__.'/API/v1/user.php';
    require __DIR__.'/API/v1/cms.php';
    require __DIR__.'/API/v1/main.php';
    require __DIR__.'/API/v1/system.php';
    require __DIR__.'/API/v1/content.php';
    require __DIR__.'/API/v1/analitics.php';
    Route::post('public/telemetry', [PublicTelemetryController::class, 'store'])->name('public.telemetry')->middleware(['throttle:api-sensitive', GuardPublicTraffic::class]);
    Route::post('public/telemetry/batch', [PublicTelemetryController::class, 'storeBatch'])->name('public.telemetry.batch')->middleware(['throttle:api-sensitive', GuardPublicTraffic::class]);
    Route::get('public/forms/{form}', [PublicFormController::class, 'schema'])->name('public.forms.schema')->middleware(['throttle:api-sensitive', GuardPublicTraffic::class]);
    Route::post('public/forms/{form}/submissions', [PublicFormSubmissionController::class, 'store'])->name('public.forms.submissions.store')->middleware(['throttle:public.forms.submit', GuardPublicTraffic::class]);
});

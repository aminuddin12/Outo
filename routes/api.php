<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    require __DIR__.'/API/v1/auth.php';
    require __DIR__.'/API/v1/user.php';
    require __DIR__.'/API/v1/cms.php';
    require __DIR__.'/API/v1/main.php';
    require __DIR__.'/API/v1/system.php';
});

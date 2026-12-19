<?php

use App\Http\Controllers\Api\v1\Auth\LoginController;
use App\Http\Controllers\Api\v1\Auth\LogoutController;
use App\Http\Controllers\Api\v1\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('register', RegisterController::class)->name('register')->middleware('throttle:auth.attempt');
    Route::post('login', LoginController::class)->name('login')->middleware('throttle:auth.attempt');
    Route::post('logout', LogoutController::class)->middleware('auth')->name('logout');
});

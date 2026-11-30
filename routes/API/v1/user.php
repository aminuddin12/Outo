<?php

use App\Http\Controllers\Api\v1\User\LocalizationController;
use App\Http\Controllers\Api\v1\User\ProfileController;
use App\Http\Controllers\Api\v1\User\RolePermissionController;
use App\Http\Controllers\Api\v1\User\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->name('user.')->middleware('auth')->group(function (): void {
    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('localization', [LocalizationController::class, 'show'])->name('localization.show');
    Route::patch('localization', [LocalizationController::class, 'update'])->name('localization.update');

    Route::get('settings', [SettingsController::class, 'show'])->name('settings.show');
    Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('roles', [RolePermissionController::class, 'roles'])->name('roles.index');
    Route::delete('roles/{role}', [RolePermissionController::class, 'destroyRole'])->name('roles.destroy');
    Route::get('permissions', [RolePermissionController::class, 'permissions'])->name('permissions.index');
    Route::put('{targetUser}/roles', [RolePermissionController::class, 'assignRoles'])->name('roles.assign');
});

<?php

use App\Http\Controllers\Admin\ActiveUsersController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PackController;
use App\Http\Controllers\Admin\ReleaseController;
use App\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::view('/privacy', 'privacy')->name('privacy');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.post');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['admin.key'])->prefix('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/active-users', [ActiveUsersController::class, 'index'])->name('admin.active-users');

    Route::get('/releases', [ReleaseController::class, 'index'])->name('admin.releases');
    Route::post('/releases', [ReleaseController::class, 'store'])->name('admin.releases.store');
    Route::post('/releases/{release}', [ReleaseController::class, 'update'])->name('admin.releases.update');
    Route::post('/releases/{release}/activate', [ReleaseController::class, 'activate'])->name('admin.releases.activate');

    Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('admin.settings.update');

    Route::get('/packs', [PackController::class, 'index'])->name('admin.packs');
    Route::post('/packs', [PackController::class, 'store'])->name('admin.packs.store');
    Route::post('/packs/{pack}/activate', [PackController::class, 'activate'])->name('admin.packs.activate');
    Route::post('/packs/{pack}', [PackController::class, 'update'])->name('admin.packs.update');

    Route::post('/devices/{device}/access', [DashboardController::class, 'updateAccess'])->name('admin.devices.access');
    Route::post('/devices/{device}/logs', [DashboardController::class, 'toggleLogs'])->name('admin.devices.logs');
    Route::delete('/devices/{device}/access', [DashboardController::class, 'revokeAccess'])->name('admin.devices.access.revoke');
    Route::delete('/devices/{device}', [DashboardController::class, 'destroy'])->name('admin.devices.destroy');

    Route::post('/devices/{device}/extend', [DashboardController::class, 'extend'])->name('admin.devices.extend');
    Route::post('/devices/{device}/disconnect', [DashboardController::class, 'disconnect'])->name('admin.devices.disconnect');
});
<?php

use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\UpdateController;
use Illuminate\Support\Facades\Route;

// Public API is rate-limited per client IP (60 requests/minute) to blunt
// registration spam, device enumeration, and config endpoint abuse.
Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/ping', [UpdateController::class, 'ping']);
    Route::post('/devices/register', [DeviceController::class, 'register']);
    Route::post('/devices/heartbeat', [DeviceController::class, 'heartbeat']);
    Route::get('/update', [UpdateController::class, 'show']);
    Route::get('/oneshield-all', [UpdateController::class, 'oneShieldBundle']);
});

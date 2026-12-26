<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceStatusController;
use App\Http\Controllers\Api\ExchangeController;
use App\Http\Controllers\Api\LicenseController;
use App\Http\Controllers\Api\UsageController;
use App\Http\Controllers\Api\UssdFlowController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/auth/jwt-public-key', [AuthController::class, 'jwtPublicKey']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');
    Route::post('/license/activate', [LicenseController::class, 'activate']);
    Route::post('/license/refresh', [LicenseController::class, 'refresh']);
    Route::post('/usage/sync', [UsageController::class, 'sync']);
    Route::post('/device/heartbeat', [DeviceStatusController::class, 'heartbeat'])->middleware('throttle:30,1');
    Route::get('/ussd-flows', [UssdFlowController::class, 'index'])->middleware('throttle:30,1');

    // Nasiye Sarif: main phone ↔ helper phones (*277* exchange hand-off).
    Route::middleware('throttle:120,1')->prefix('exchange')->group(function (): void {
        Route::post('/jobs', [ExchangeController::class, 'store']);
        Route::post('/jobs/status', [ExchangeController::class, 'status']);
        Route::post('/jobs/claim', [ExchangeController::class, 'claim']);
        Route::post('/jobs/mine', [ExchangeController::class, 'mine']);
        Route::post('/jobs/{job}/result', [ExchangeController::class, 'result'])->whereNumber('job');
        Route::post('/jobs/{job}/take-back', [ExchangeController::class, 'takeBack'])->whereNumber('job');
        Route::post('/attempts', [ExchangeController::class, 'attempts']);
    });
});

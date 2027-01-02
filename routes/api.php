<?php

use App\Http\Controllers\Api\OfficialTransferController;
use App\Http\Controllers\Api\TelemetryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Rute internal API untuk integrasi sistem dan dasbor monitoring terpusat.
|
*/

Route::prefix('v1/internal')->group(function () {
    Route::middleware('monitoring.auth')->get('/telemetry', [TelemetryController::class, 'index']);

    Route::middleware('official_transfer.auth')->group(function () {
        Route::post('/officials/transfer', [OfficialTransferController::class, 'transfer']);
        Route::post('/officials/revoke', [OfficialTransferController::class, 'revoke']);
    });
});

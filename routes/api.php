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

Route::middleware('monitoring.auth')->prefix('v1/internal')->group(function () {
    Route::get('/telemetry', [TelemetryController::class, 'index']);
    Route::post('/officials/transfer', [OfficialTransferController::class, 'transfer']);
    Route::post('/officials/revoke', [OfficialTransferController::class, 'revoke']);
});

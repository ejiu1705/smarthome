<?php

use App\Http\Controllers\DeviceIngestionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['device.token', 'throttle:120,1'])->prefix('v1/device')->group(function () {
    Route::post('/telemetry', [DeviceIngestionController::class, 'telemetry']);
    Route::post('/log', [DeviceIngestionController::class, 'log']);
    Route::get('/commands', [DeviceIngestionController::class, 'commands']);
    Route::post('/ack', [DeviceIngestionController::class, 'ack']);
    Route::get('/config', [DeviceIngestionController::class, 'config']);
});

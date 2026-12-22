<?php

use App\\Http\\Controllers\\DeviceIngestionController;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Route;

Route::get('/v1/health', function () {
    $dbOk = true;
    try {
        DB::select('SELECT 1');
    } catch (\\Throwable $e) {
        $dbOk = false;
    }

    return response()->json([
        'status' => $dbOk ? 'ok' : 'degraded',
        'app' => config('app.name'),
        'database' => $dbOk ? 'connected' : 'error',
        'time' => now()->toIso8601String(),
    ], $dbOk ? 200 : 503);
})->middleware('throttle:60,1');

Route::middleware(['device.token', 'throttle:120,1'])->prefix('v1/device')->group(function () {
    Route::post('/telemetry', [DeviceIngestionController::class, 'telemetry']);
    Route::post('/log', [DeviceIngestionController::class, 'log']);
    Route::get('/commands', [DeviceIngestionController::class, 'commands']);
    Route::post('/ack', [DeviceIngestionController::class, 'ack']);
    Route::get('/config', [DeviceIngestionController::class, 'config']);
});

// Native Android API (Sanctum token auth); existing ESP32 routes above remain unchanged.
require __DIR__.'/mobile-api-routes.php';

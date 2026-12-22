/*
 * Token-authenticated API routes for the native Android client.
 * Existing /v1/device/* routes remain in routes/api.php and are not changed here.
 */
\\Illuminate\\Support\\Facades\\Route::prefix('v1/mobile')->group(function () {
    \\Illuminate\\Support\\Facades\\Route::post('/login', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'login'])->middleware('throttle:5,1');
    \\Illuminate\\Support\\Facades\\Route::post('/register', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'register'])->middleware('throttle:3,1');
    \\Illuminate\\Support\\Facades\\Route::post('/password/forgot', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'forgotPassword'])->middleware('throttle:3,1');
    \\Illuminate\\Support\\Facades\\Route::post('/password/reset', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'resetPassword'])->middleware('throttle:5,1');

    \\Illuminate\\Support\\Facades\\Route::middleware('auth:sanctum')->group(function () {
        \\Illuminate\\Support\\Facades\\Route::post('/logout', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'logout']);
        \\Illuminate\\Support\\Facades\\Route::get('/me', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'me']);
        \\Illuminate\\Support\\Facades\\Route::get('/devices', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'devices']);
        \\Illuminate\\Support\\Facades\\Route::post('/devices', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'addDevice'])->middleware('throttle:10,1');
        \\Illuminate\\Support\\Facades\\Route::post('/devices/{device}/rotate-token', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'rotateDeviceToken'])->middleware('throttle:5,1');
        \\Illuminate\\Support\\Facades\\Route::delete('/devices/{device}', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'deleteDevice']);
        \\Illuminate\\Support\\Facades\\Route::get('/profile', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'profile']);
        \\Illuminate\\Support\\Facades\\Route::put('/profile', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'updateProfile'])->middleware('throttle:10,1');
        \\Illuminate\\Support\\Facades\\Route::post('/profile/test-telegram', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'testTelegram'])->middleware('throttle:3,1');
        \\Illuminate\\Support\\Facades\\Route::delete('/account', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'deleteAccount'])->middleware('throttle:3,1');

        \\Illuminate\\Support\\Facades\\Route::get('/dashboard', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'dashboard']);
        \\Illuminate\\Support\\Facades\\Route::get('/lamps', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'lamps']);
        \\Illuminate\\Support\\Facades\\Route::post('/lamps', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'addLamp'])->middleware('throttle:10,1');
        \\Illuminate\\Support\\Facades\\Route::delete('/lamps/{lamp}', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'deleteLamp']);
        \\Illuminate\\Support\\Facades\\Route::post('/lamps/{lamp}/toggle', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'toggleLamp'])->middleware('throttle:60,1');
        \\Illuminate\\Support\\Facades\\Route::post('/lamps/toggle-all', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'toggleAllLamps'])->middleware('throttle:30,1');
        \\Illuminate\\Support\\Facades\\Route::post('/commands', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'command'])->middleware('throttle:30,1');

        \\Illuminate\\Support\\Facades\\Route::get('/automation', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'automation']);
        \\Illuminate\\Support\\Facades\\Route::patch('/automation/{rule}', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'updateRule'])->middleware('throttle:30,1');
        \\Illuminate\\Support\\Facades\\Route::post('/automation/schedules', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'createSchedule'])->middleware('throttle:20,1');
        \\Illuminate\\Support\\Facades\\Route::patch('/automation/schedules/{schedule}/toggle', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'toggleSchedule'])->middleware('throttle:30,1');
        \\Illuminate\\Support\\Facades\\Route::delete('/automation/schedules/{schedule}', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'deleteSchedule'])->middleware('throttle:20,1');

        \\Illuminate\\Support\\Facades\\Route::get('/activity', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'activity']);
        \\Illuminate\\Support\\Facades\\Route::post('/activity/{command}/retry', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'retryCommand'])->middleware('throttle:20,1');

        \\Illuminate\\Support\\Facades\\Route::get('/debug', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'debug']);
        \\Illuminate\\Support\\Facades\\Route::get('/debug/export', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'debugExport']);
        \\Illuminate\\Support\\Facades\\Route::post('/debug/recover', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'recover'])->middleware('throttle:20,1');
        \\Illuminate\\Support\\Facades\\Route::post('/debug/simulate', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'simulate'])->middleware('throttle:20,1');
        \\Illuminate\\Support\\Facades\\Route::post('/debug/logs/{log}/resolve', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'resolveLog']);
        \\Illuminate\\Support\\Facades\\Route::delete('/debug/logs/resolved', [\\App\\Http\\Controllers\\Api\\MobileApiController::class, 'clearResolvedLogs']);
    });
});

<?php

use App\Services\AlertNotificationService;
use App\Services\DataPruningService;
use App\Services\ScheduleEvaluatorService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('smarthome:status', function () {
    $this->info('SmartHome app ready. MQTT listener: php artisan smarthome:mqtt-listen');
})->purpose('Show SmartHome integration quick status');

Artisan::command('smarthome:prune {--telemetry-days=} {--logs-days=}', function (DataPruningService $pruner) {
    $result = $pruner->prune(
        $this->option('telemetry-days') ? (int) $this->option('telemetry-days') : null,
        $this->option('logs-days') ? (int) $this->option('logs-days') : null
    );
    $this->info("Pruned: {$result['readings']} readings, {$result['logs']} logs, {$result['commands']} commands.");
})->purpose('Prune expired telemetry, resolved logs, and old commands');

Artisan::command('smarthome:run-schedules', function (ScheduleEvaluatorService $evaluator) {
    $count = $evaluator->evaluateDueSchedules();
    $this->info("Evaluated schedules: {$count} triggered.");
})->purpose('Evaluate and dispatch due SmartHome time-based schedules');

Artisan::command('smarthome:check-offline', function (AlertNotificationService $alerts) {
    $count = $alerts->checkOfflineDevices();
    $this->info("Offline watchdog: {$count} alerts sent.");
})->purpose('Send Telegram alerts for ESP32 devices that went offline');

Schedule::command('smarthome:prune')->dailyAt('03:15');
Schedule::command('smarthome:run-schedules')->everyMinute();
Schedule::command('smarthome:check-offline')->everyFiveMinutes();

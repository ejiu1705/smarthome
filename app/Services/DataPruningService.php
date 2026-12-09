<?php

namespace App\Services;

use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use Illuminate\Support\Facades\Cache;
use Throwable;

class DataPruningService
{
    /**
     * Prune expired telemetry, resolved logs, and old commands to stay lean on free-tier databases.
     *
     * @return array{readings:int,logs:int,commands:int}
     */
    public function prune(?int $telemetryDays = null, ?int $logsDays = null): array
    {
        $telemetryDays = max(1, $telemetryDays ?? (int) config('services.device.retention_telemetry_days', 14));
        $logsDays = max(1, $logsDays ?? (int) config('services.device.retention_logs_days', 30));

        $readingsDeleted = SensorReading::where('recorded_at', '<', now()->subDays($telemetryDays))->delete();
        $logsDeleted = DeviceLog::whereNotNull('resolved_at')
            ->where('occurred_at', '<', now()->subDays($logsDays))
            ->delete();
        $commandsDeleted = DeviceCommand::where('created_at', '<', now()->subDays($logsDays))->delete();

        return [
            'readings' => $readingsDeleted,
            'logs' => $logsDeleted,
            'commands' => $commandsDeleted,
        ];
    }

    /**
     * Serverless-friendly opportunistic pruning: runs at most once every 6 hours without needing a paid cron worker.
     */
    public function maybeOpportunisticPrune(): void
    {
        try {
            if (!Cache::add('smarthome:last_auto_prune', now()->timestamp, now()->addHours(6))) {
                return;
            }
            $this->prune();
        } catch (Throwable $e) {
            report($e);
        }
    }
}

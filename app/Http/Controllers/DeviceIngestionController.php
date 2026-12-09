<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\SmartLamp;
use App\Services\CommandDispatchService;
use App\Services\ScheduleEvaluatorService;
use App\Services\TelemetryIngestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceIngestionController extends Controller
{
    public function telemetry(
        Request $request,
        TelemetryIngestionService $ingestion,
        CommandDispatchService $dispatcher,
        ScheduleEvaluatorService $schedules
    ): JsonResponse {
        $data = $request->validate([
            'device_id' => ['nullable', 'string', 'max:80'],
            'timestamp' => ['nullable', 'date'],
            'temperature_c' => ['nullable', 'numeric'],
            'air_humidity_percent' => ['nullable', 'numeric', 'between:0,100'],
            'soil_raw' => ['nullable', 'integer'],
            'soil_percent' => ['nullable', 'numeric', 'between:0,100'],
            'light_raw' => ['nullable', 'integer'],
            'light_percent' => ['nullable', 'numeric', 'between:0,100'],
            'distance_cm' => ['nullable', 'numeric'],
            'door_open' => ['nullable', 'boolean'],
            'motion_detected' => ['nullable', 'boolean'],
            'pump_on' => ['nullable', 'boolean'],
            'led_on' => ['nullable', 'boolean'],
            'lamps' => ['nullable', 'array'],
            'buzzer_on' => ['nullable', 'boolean'],
            'watering_mode' => ['nullable', 'in:AUTO,MANUAL,auto,manual'],
            'watering_lockout' => ['nullable', 'boolean'],
            'door_lockout' => ['nullable', 'boolean'],
            'soil_sensor' => ['nullable', 'in:OK,ERROR,UNKNOWN'],
            'dht_sensor' => ['nullable', 'in:OK,ERROR,UNKNOWN'],
            'wifi_rssi' => ['nullable', 'integer'],
            'errors' => ['nullable', 'array'],
        ]);

        /** @var Device|null $authDevice */
        $authDevice = $request->attributes->get('authenticated_device');
        $deviceId = $authDevice?->device_key ?? (string) ($data['device_id'] ?? 'esp32-main');
        $data['device_id'] = $deviceId;

        $ingestion->handle($data, 'http-remote');
        $schedules->evaluateDueSchedules($deviceId);
        $pending = $dispatcher->pullPendingForDevice($deviceId, 5);

        return response()->json([
            'accepted' => true,
            'device_id' => $deviceId,
            'received_at' => now()->toIso8601String(),
            'pending_commands' => $pending,
        ], 202);
    }

    public function log(Request $request, TelemetryIngestionService $ingestion): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['nullable', 'string', 'max:80'],
            'level' => ['required', 'in:debug,info,notice,warning,error,critical,alert,emergency'],
            'module' => ['nullable', 'string', 'max:80'],
            'code' => ['nullable', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:2000'],
            'context' => ['nullable', 'array'],
            'timestamp' => ['nullable', 'date'],
        ]);

        /** @var Device|null $authDevice */
        $authDevice = $request->attributes->get('authenticated_device');
        $deviceId = $authDevice?->device_key ?? (string) ($data['device_id'] ?? 'esp32-main');
        $ingestion->storeLog($data, $deviceId);

        return response()->json(['accepted' => true, 'device_id' => $deviceId], 202);
    }

    public function commands(
        Request $request,
        CommandDispatchService $dispatcher,
        ScheduleEvaluatorService $schedules
    ): JsonResponse {
        /** @var Device|null $authDevice */
        $authDevice = $request->attributes->get('authenticated_device');
        $deviceId = $authDevice?->device_key ?? (string) $request->query('device_id', 'esp32-main');
        $limit = (int) $request->query('limit', 5);

        $schedules->evaluateDueSchedules($deviceId);
        $commands = $dispatcher->pullPendingForDevice($deviceId, $limit);

        return response()->json([
            'device_id' => $deviceId,
            'server_time' => now()->toIso8601String(),
            'commands' => $commands,
        ]);
    }

    public function ack(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['nullable', 'string', 'max:80'],
            'request_id' => ['required', 'string', 'max:100'],
            'accepted' => ['required', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var Device|null $authDevice */
        $authDevice = $request->attributes->get('authenticated_device');
        $query = DeviceCommand::where('request_id', $data['request_id']);
        if ($authDevice) {
            $query->where('device_key', $authDevice->device_key);
        }

        $command = $query->first();
        if (!$command) {
            return response()->json(['acknowledged' => false, 'message' => 'Command request_id not found'], 404);
        }

        $command->update([
            'status' => $data['accepted'] ? 'acknowledged' : 'failed',
            'error_message' => $data['message'] ?? null,
        ]);

        return response()->json([
            'acknowledged' => true,
            'status' => $command->status,
        ]);
    }

    public function config(Request $request): JsonResponse
    {
        /** @var Device|null $authDevice */
        $authDevice = $request->attributes->get('authenticated_device');
        $deviceId = $authDevice?->device_key ?? 'esp32-main';

        $rulesQuery = AutomationRule::orderBy('updated_at')->orderBy('id');
        $lampsQuery = SmartLamp::orderBy('updated_at')->orderBy('id');

        if ($authDevice) {
            $rulesQuery->where('user_id', $authDevice->user_id);
            $lampsQuery->where('user_id', $authDevice->user_id);
        }

        $rules = $rulesQuery->get()->mapWithKeys(fn ($rule) => [
            $rule->rule_key => [
                'enabled' => (bool) $rule->enabled,
                'config' => $rule->config ?? [],
            ],
        ]);

        $lamps = $lampsQuery->get()->mapWithKeys(fn ($lamp) => [
            (string) $lamp->gpio_pin => [
                'lamp_key' => $lamp->lamp_key,
                'name' => $lamp->name,
                'gpio_pin' => $lamp->gpio_pin,
                'is_on' => (bool) $lamp->is_on,
            ],
        ])->values();

        return response()->json([
            'device_id' => $deviceId,
            'server_time' => now()->toIso8601String(),
            'rules' => $rules,
            'lamps' => $lamps,
        ]);
    }
}

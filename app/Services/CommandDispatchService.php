<?php

namespace App\Services;

use App\Models\DeviceCommand;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CommandDispatchService
{
    public function __construct(private readonly MqttService $mqtt)
    {
    }

    /**
     * Dispatch a remote command to ESP32 using Hybrid transport:
     * 1. Attempts instant MQTT push (when mode is hybrid or mqtt_only).
     * 2. In hybrid/http mode, queues the command for ESP32 HTTP remote polling
     *    so remote control still works even without a local Mosquitto broker.
     *
     * @return array{command:DeviceCommand,transport:string,delivered:bool,error:?string}
     */
    public function dispatch(
        User $user,
        string $actionKey,
        array $payload,
        ?string $value = null,
        string $deviceKey = 'esp32-main'
    ): array {
        $requestId = (string) ($payload['request_id'] ?? Str::uuid());
        $payload['device_id'] = $payload['device_id'] ?? $deviceKey;
        $payload['request_id'] = $requestId;
        $payload['issued_at'] = $payload['issued_at'] ?? now()->toIso8601String();

        $transportMode = (string) config('services.device.transport', 'hybrid');

        $command = $user->commands()->create([
            'device_key' => $deviceKey,
            'action' => $actionKey,
            'value' => $value,
            'payload' => $payload + ['transport_mode' => $transportMode],
            'status' => 'queued',
            'request_id' => $requestId,
        ]);

        if ($transportMode === 'http') {
            return [
                'command' => $command,
                'transport' => 'http_queue',
                'delivered' => true,
                'error' => null,
            ];
        }

        try {
            $this->mqtt->publishCommand($payload);
            $command->update([
                'status' => 'published',
                'published_at' => now(),
                'payload' => ($command->payload ?? []) + ['delivered_via' => 'mqtt'],
            ]);

            return [
                'command' => $command,
                'transport' => 'mqtt',
                'delivered' => true,
                'error' => null,
            ];
        } catch (Throwable $e) {
            report($e);

            if ($transportMode === 'mqtt_only') {
                $command->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);

                return [
                    'command' => $command,
                    'transport' => 'mqtt',
                    'delivered' => false,
                    'error' => $e->getMessage(),
                ];
            }

            // Hybrid mode: keep status 'queued' so ESP32 pulls it via HTTP remote polling.
            $command->update([
                'status' => 'queued',
                'error_message' => null,
                'payload' => ($command->payload ?? []) + ['delivered_via' => 'http_queue'],
            ]);

            return [
                'command' => $command,
                'transport' => 'http_queue',
                'delivered' => true,
                'error' => null,
            ];
        }
    }

    /**
     * Pull and mark queued commands for an ESP32 polling over HTTP.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pullPendingForDevice(string $deviceKey = 'esp32-main', int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));

        return DB::transaction(function () use ($deviceKey, $limit): array {
            // Only deliver recent queued commands (last 10 minutes) so stale commands don't fire unexpectedly after long power loss.
            $commands = DeviceCommand::where('device_key', $deviceKey)
                ->where('status', 'queued')
                ->where('created_at', '>=', now()->subMinutes(10))
                ->orderBy('id')
                ->limit($limit)
                ->get();

            $out = [];
            foreach ($commands as $cmd) {
                $payload = is_array($cmd->payload) ? $cmd->payload : [];
                $updatedPayload = $payload + ['delivered_via' => 'http_poll'];

                // Atomic conditional claim prevents duplicate execution on concurrent polls
                $claimed = DeviceCommand::whereKey($cmd->id)
                    ->where('status', 'queued')
                    ->update([
                        'status' => 'published',
                        'published_at' => now(),
                        'payload' => json_encode($updatedPayload),
                    ]);

                if ($claimed !== 1) {
                    continue;
                }

                $out[] = [
                    'request_id' => $cmd->request_id,
                    'device_id' => $cmd->device_key,
                    'device' => $payload['device'] ?? explode('.', $cmd->action)[0],
                    'action' => $payload['action'] ?? (explode('.', $cmd->action)[1] ?? $cmd->action),
                    'target' => $payload['target'] ?? null,
                    'pin' => $payload['pin'] ?? null,
                    'pins' => $payload['pins'] ?? null,
                    'value' => $payload['value'] ?? $cmd->value,
                    'rule' => $payload['rule'] ?? null,
                    'enabled' => $payload['enabled'] ?? null,
                    'config' => $payload['config'] ?? null,
                    'issued_at' => $payload['issued_at'] ?? $cmd->created_at?->toIso8601String(),
                ];
            }

            return $out;
        });
    }
}

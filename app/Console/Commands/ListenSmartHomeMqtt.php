<?php

namespace App\Console\Commands;

use App\Services\TelemetryIngestionService;
use Illuminate\Console\Command;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Throwable;

class ListenSmartHomeMqtt extends Command
{
    protected $signature = 'smarthome:mqtt-listen';
    protected $description = 'Listen to SmartHome MQTT telemetry, status and diagnostic logs';

    public function handle(TelemetryIngestionService $ingestion): int
    {
        $cfg = config('services.smarthome_mqtt');
        $client = new MqttClient($cfg['host'], $cfg['port'], $cfg['client_id'].'-listener');
        $settings = (new ConnectionSettings())->setConnectTimeout(10)->setKeepAliveInterval(60);
        if (!empty($cfg['username'])) $settings = $settings->setUsername($cfg['username'])->setPassword($cfg['password'] ?? null);
        if (!empty($cfg['tls'])) $settings = $settings->setUseTls(true);
        try {
            $client->connect($settings, true);
            $this->info('Connected to MQTT broker '.$cfg['host'].':'.$cfg['port']);
            $client->subscribe($cfg['telemetry_topic'], function (string $topic, string $message) use ($ingestion) {
                try { $ingestion->handle(json_decode($message, true, 512, JSON_THROW_ON_ERROR), 'mqtt'); $this->line('Telemetry received'); }
                catch (Throwable $e) { report($e); $this->error('Invalid telemetry: '.$e->getMessage()); }
            }, 1);
            $client->subscribe($cfg['status_topic'], function (string $topic, string $message) use ($ingestion) {
                try { $data = json_decode($message, true, 512, JSON_THROW_ON_ERROR); if (array_intersect(['temperature_c','air_humidity_percent','soil_raw','light_raw','door_open','pump_on','led_on','lamps'], array_keys($data))) $ingestion->handle($data, 'mqtt-status'); }
                catch (Throwable $e) { report($e); $this->error('Invalid status: '.$e->getMessage()); }
            }, 1);
            $client->subscribe($cfg['ack_topic'], function (string $topic, string $message) {
                try {
                    $data = json_decode($message, true, 512, JSON_THROW_ON_ERROR);
                    $command = \App\Models\DeviceCommand::where('request_id', $data['request_id'] ?? '')->first();
                    if ($command) $command->update(['status' => !empty($data['accepted']) ? 'acknowledged' : 'failed', 'error_message' => $data['message'] ?? null]);
                    $this->line('Command acknowledgement received');
                } catch (Throwable $e) { report($e); $this->error('Invalid acknowledgement: '.$e->getMessage()); }
            }, 1);
            $client->subscribe($cfg['log_topic'], function (string $topic, string $message) use ($ingestion) {
                try { $data = json_decode($message, true, 512, JSON_THROW_ON_ERROR); $ingestion->storeLog($data, $data['device_id'] ?? 'esp32-main'); $this->warn('Device log: '.($data['code'] ?? 'unknown')); }
                catch (Throwable $e) { report($e); $this->error('Invalid device log: '.$e->getMessage()); }
            }, 1);
            $client->loop(true);
        } catch (Throwable $e) {
            report($e); $this->error('MQTT listener stopped: '.$e->getMessage());
            try { $client->disconnect(); } catch (Throwable) {}
            return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
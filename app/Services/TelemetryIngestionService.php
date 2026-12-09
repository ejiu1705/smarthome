<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Models\SmartLamp;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class TelemetryIngestionService
{
    public function handle(array $data, string $source = 'mqtt'): SensorReading
    {
        $recordedAt = isset($data['timestamp']) ? Carbon::parse($data['timestamp']) : now();
        $deviceKey = (string) ($data['device_id'] ?? 'esp32-main');
        $temp = $data['temperature_c'] ?? $data['temperature'] ?? null;
        $humidity = $data['air_humidity_percent'] ?? $data['humidity'] ?? null;
        $soilRaw = isset($data['soil_raw']) ? (int) $data['soil_raw'] : null;
        $wifiRssi = isset($data['wifi_rssi']) ? (int) $data['wifi_rssi'] : null;

        // Normalize sensor health flags inside payload when firmware omits them.
        $payload = $data + ['source' => $source];
        if (!isset($payload['soil_sensor']) && $soilRaw !== null) {
            $payload['soil_sensor'] = ($soilRaw >= 4090 || $soilRaw <= 5) ? 'ERROR' : 'OK';
        }
        if (!isset($payload['dht_sensor'])) {
            $payload['dht_sensor'] = ($temp === null && $humidity === null) ? 'ERROR' : 'OK';
        }

        $reading = SensorReading::create([
            'device_key' => $deviceKey,
            'temperature_c' => $temp,
            'air_humidity' => $humidity,
            'soil_raw' => $soilRaw,
            'soil_percent' => $data['soil_percent'] ?? null,
            'light_raw' => $data['light_raw'] ?? null,
            'light_percent' => $data['light_percent'] ?? null,
            'distance_cm' => $data['distance_cm'] ?? null,
            'door_open' => $data['door_open'] ?? null,
            'motion_detected' => $data['motion_detected'] ?? null,
            'pump_on' => isset($data['pump_on']) ? (bool) $data['pump_on'] : (isset($data['pump']) ? strtoupper((string) $data['pump']) === 'ON' : null),
            'watering_mode' => $data['watering_mode'] ?? $data['mode'] ?? null,
            'wifi_rssi' => $wifiRssi,
            'payload' => $payload,
            'recorded_at' => $recordedAt,
        ]);

        if (!empty($data['errors']) && is_array($data['errors'])) {
            foreach ($data['errors'] as $error) {
                $this->storeLog((array) $error, $deviceKey, $recordedAt);
            }
        }

        if (!empty($data['lamps']) && is_array($data['lamps'])) {
            $ownerId = Device::where('device_key', $deviceKey)->value('user_id');
            foreach ($data['lamps'] as $lampKey => $state) {
                $q = SmartLamp::where('lamp_key', (string) $lampKey);
                if ($ownerId) {
                    $q->where('user_id', $ownerId);
                }
                $q->update(['is_on' => (bool) $state]);
            }
        }

        $this->evaluateAnomalies($reading, $payload, $recordedAt);
        app(DataPruningService::class)->maybeOpportunisticPrune();

        return $reading;
    }

    public function storeLog(array $data, string $deviceKey = 'esp32-main', $occurredAt = null): DeviceLog
    {
        $code = (string) ($data['code'] ?? 'DEVICE_LOG');
        $message = (string) ($data['message'] ?? 'Device reported a diagnostic event');
        $level = strtolower((string) ($data['level'] ?? 'error'));
        if (!in_array($level, ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'], true)) {
            $level = 'error';
        }

        $log = DeviceLog::create([
            'device_key' => $deviceKey,
            'level' => $level,
            'module' => (string) ($data['module'] ?? 'system'),
            'code' => $code,
            'message' => $message,
            'suggestion' => app(DiagnosticsService::class)->suggestion($code, $message),
            'context' => $data['context'] ?? null,
            'occurred_at' => $occurredAt ?? (isset($data['timestamp']) ? Carbon::parse($data['timestamp']) : now()),
        ]);

        Log::log($level, $message, ['device_code' => $code]);
        app(AlertNotificationService::class)->notifyDeviceLog($log);

        return $log;
    }

    /**
     * Automatically raise deduplicated diagnostic alerts on abnormal readings
     * and auto-resolve open anomalies once fresh healthy telemetry arrives.
     */
    private function evaluateAnomalies(SensorReading $reading, array $payload, Carbon $recordedAt): void
    {
        $deviceKey = $reading->device_key;

        // 1. Soil sensor check
        $soilBad = (($payload['soil_sensor'] ?? null) === 'ERROR')
            || ($reading->soil_raw !== null && ($reading->soil_raw >= 4090 || $reading->soil_raw <= 5));
        if ($soilBad) {
            $this->storeLogIfNotRecent($deviceKey, 'SOIL_SENSOR_INVALID', [
                'level' => 'error',
                'module' => 'soil_sensor',
                'message' => 'Pembacaan sensor kelembapan tanah di luar rentang normal (ADC: '.($reading->soil_raw ?? 'null').').',
                'context' => ['soil_raw' => $reading->soil_raw, 'soil_percent' => $reading->soil_percent, 'auto_detected' => true],
            ], $recordedAt);
        } elseif ($reading->soil_raw !== null) {
            $this->autoResolve($deviceKey, 'SOIL_SENSOR_INVALID', 'Auto-resolved: pembacaan sensor tanah kembali normal (ADC '.$reading->soil_raw.').');
        }

        // 2. DHT22 check
        $dhtBad = (($payload['dht_sensor'] ?? null) === 'ERROR')
            || ($reading->temperature_c === null && $reading->air_humidity === null);
        if ($dhtBad) {
            $this->storeLogIfNotRecent($deviceKey, 'DHT_READ_FAILED', [
                'level' => 'error',
                'module' => 'dht22',
                'message' => 'Sensor DHT22 gagal membaca suhu dan kelembapan udara.',
                'context' => ['temperature_c' => $reading->temperature_c, 'air_humidity' => $reading->air_humidity, 'auto_detected' => true],
            ], $recordedAt);
        } elseif ($reading->temperature_c !== null && $reading->air_humidity !== null) {
            $this->autoResolve($deviceKey, 'DHT_READ_FAILED', 'Auto-resolved: sensor DHT22 kembali mengirim suhu & kelembapan valid.');
        }

        // 3. Pump lockout check
        if (!empty($payload['watering_lockout'])) {
            $this->storeLogIfNotRecent($deviceKey, 'PUMP_MAX_RUNTIME', [
                'level' => 'warning',
                'module' => 'pump',
                'message' => 'Safety lockout pompa aktif pada ESP32.',
                'context' => ['watering_lockout' => true, 'pump_on' => $reading->pump_on, 'auto_detected' => true],
            ], $recordedAt);
        } elseif (array_key_exists('watering_lockout', $payload) && !$payload['watering_lockout']) {
            $this->autoResolve($deviceKey, 'PUMP_MAX_RUNTIME', 'Auto-resolved: safety lockout pompa sudah nonaktif.');
        }

        // 4. Door lockout check
        if (!empty($payload['door_lockout'])) {
            $this->storeLogIfNotRecent($deviceKey, 'DOOR_LOCKOUT', [
                'level' => 'warning',
                'module' => 'door',
                'message' => 'Lockout keamanan pintu aktif akibat percobaan PIN gagal.',
                'context' => ['door_lockout' => true, 'auto_detected' => true],
            ], $recordedAt);
        } elseif (array_key_exists('door_lockout', $payload) && !$payload['door_lockout']) {
            $this->autoResolve($deviceKey, 'DOOR_LOCKOUT', 'Auto-resolved: lockout pintu sudah dibuka kembali.');
        }

        // 5. Weak Wi-Fi RSSI check
        if ($reading->wifi_rssi !== null && $reading->wifi_rssi <= -82) {
            $this->storeLogIfNotRecent($deviceKey, 'WIFI_WEAK_SIGNAL', [
                'level' => 'warning',
                'module' => 'wifi',
                'message' => 'Sinyal Wi-Fi ESP32 lemah ('.$reading->wifi_rssi.' dBm).',
                'context' => ['wifi_rssi' => $reading->wifi_rssi, 'auto_detected' => true],
            ], $recordedAt);
        } elseif ($reading->wifi_rssi !== null && $reading->wifi_rssi >= -75) {
            $this->autoResolve($deviceKey, 'WIFI_WEAK_SIGNAL', 'Auto-resolved: kualitas sinyal Wi-Fi kembali baik ('.$reading->wifi_rssi.' dBm).');
        }
    }

    private function storeLogIfNotRecent(string $deviceKey, string $code, array $data, Carbon $recordedAt): void
    {
        $exists = DeviceLog::where('device_key', $deviceKey)
            ->where('code', $code)
            ->whereNull('resolved_at')
            ->where('occurred_at', '>=', now()->subMinutes(10))
            ->exists();

        if (!$exists) {
            $this->storeLog($data + ['code' => $code], $deviceKey, $recordedAt);
        }
    }

    private function autoResolve(string $deviceKey, string $code, string $note): void
    {
        DeviceLog::where('device_key', $deviceKey)
            ->where('code', $code)
            ->whereNull('resolved_at')
            ->update([
                'resolved_at' => now(),
                'resolution_note' => $note,
            ]);
    }

    /**
     * Built-in test scenario simulator for verifying Dashboard, anomaly detection, and Debug recovery.
     */
    public function simulateScenario(string $scenario, string $deviceKey = 'esp32-main'): string
    {
        $base = [
            'device_id' => $deviceKey,
            'temperature_c' => round(27.5 + mt_rand(0, 30) / 10, 1),
            'air_humidity_percent' => round(62 + mt_rand(0, 140) / 10, 1),
            'soil_raw' => mt_rand(1650, 2150),
            'soil_percent' => round(42 + mt_rand(0, 180) / 10, 1),
            'light_raw' => mt_rand(650, 950),
            'light_percent' => round(55 + mt_rand(0, 250) / 10, 1),
            'distance_cm' => round(35 + mt_rand(0, 800) / 10, 1),
            'door_open' => false,
            'motion_detected' => false,
            'pump_on' => false,
            'watering_mode' => 'AUTO',
            'watering_lockout' => false,
            'door_lockout' => false,
            'wifi_rssi' => mt_rand(-62, -48),
            'soil_sensor' => 'OK',
            'dht_sensor' => 'OK',
        ];

        return match ($scenario) {
            'normal_telemetry' => (function () use ($base) {
                $this->handle($base, 'simulator');

                return 'Simulasi telemetri normal dikirim. ESP32 kini tampil Online dan anomali lama yang pulih otomatis ditandai selesai.';
            })(),
            'soil_error' => (function () use ($base) {
                $this->handle(array_merge($base, [
                    'soil_raw' => 4095,
                    'soil_percent' => 0,
                    'soil_sensor' => 'ERROR',
                ]), 'simulator');

                return 'Simulasi error sensor tanah (SOIL_SENSOR_INVALID, ADC 4095) berhasil dibuat.';
            })(),
            'pump_timeout' => (function () use ($base) {
                $this->handle(array_merge($base, [
                    'pump_on' => false,
                    'watering_lockout' => true,
                ]), 'simulator');

                return 'Simulasi pengaman waktu pompa (PUMP_MAX_RUNTIME & watering_lockout aktif) berhasil dibuat.';
            })(),
            'dht_error' => (function () use ($base) {
                $this->handle(array_merge($base, [
                    'temperature_c' => null,
                    'air_humidity_percent' => null,
                    'dht_sensor' => 'ERROR',
                ]), 'simulator');

                return 'Simulasi error sensor DHT22 (DHT_READ_FAILED) berhasil dibuat.';
            })(),
            'door_lockout' => (function () use ($base) {
                $this->handle(array_merge($base, [
                    'door_open' => false,
                    'door_lockout' => true,
                ]), 'simulator');

                return 'Simulasi lockout pintu (DOOR_LOCKOUT) berhasil dibuat.';
            })(),
            default => 'Skenario simulasi tidak dikenali.',
        };
    }
}

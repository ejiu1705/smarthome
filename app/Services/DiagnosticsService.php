<?php

namespace App\Services;

use App\Models\SensorReading;

class DiagnosticsService
{
    public function suggestion(string $code, string $message = ''): string
    {
        $hints = [
            'DHT_READ_FAILED' => 'Periksa kabel VCC, GND, DATA DHT22, resistor pull-up 4.7k–10k, dan interval pembacaan minimal sekitar 2 detik.',
            'SOIL_SENSOR_INVALID' => 'Periksa konektor sensor, tegangan keluaran analog, dan pastikan ADC ESP32 menerima maksimal 3.3V.',
            'WIFI_DISCONNECTED' => 'Periksa SSID/password, kekuatan sinyal, dan pastikan ESP32 berada pada jaringan 2.4 GHz.',
            'WIFI_WEAK_SIGNAL' => 'Sinyal Wi-Fi ESP32 lemah (<= -82 dBm). Dekatkan router/repeater 2.4 GHz atau pindahkan posisi antena ESP32 dari penghalang logam.',
            'MQTT_DISCONNECTED' => 'Periksa alamat broker, port 1883/8883, kredensial, firewall, dan koneksi Wi-Fi ESP32.',
            'PUMP_MAX_RUNTIME' => 'Pompa dihentikan oleh pengaman waktu. Periksa debit air, sensor tanah, kebocoran, dan ambang kelembapan sebelum reset.',
            'ULTRASONIC_NO_ECHO' => 'Periksa TRIG/ECHO, ground bersama, arah sensor, dan pembagi tegangan pada pin ECHO HC-SR04.',
            'SERVO_ATTACH_FAILED' => 'Periksa sinyal servo, catu 5V eksternal, ground bersama, dan rentang pulsa servo.',
            'DOOR_LOCKOUT' => 'Terlalu banyak PIN salah. Tunggu masa lockout selesai atau gunakan tombol Reset Lockout Pintu yang aman.',
            'DEVICE_OFFLINE' => 'ESP32 tidak mengirim heartbeat. Periksa catu daya, Wi-Fi, broker MQTT, dan kabel USB untuk serial monitor.',
            'COMMAND_JSON_INVALID' => 'Payload perintah MQTT gagal di-parse oleh ESP32. Periksa ukuran buffer ArduinoJson dan format JSON.',
            'COMMAND_REJECTED' => 'Perintah ditolak oleh validasi/safety interlock firmware ESP32. Periksa status sensor dan safety lock terlebih dahulu.',
            'BROWNOUT_DETECTED' => 'Catu daya drop saat aktuator menyala. Pisahkan power supply servo/pompa dari ESP32 dan satukan jalur GND.',
        ];
        if (isset($hints[$code])) {
            return $hints[$code];
        }
        if (str_contains(strtolower($message), 'brownout')) {
            return $hints['BROWNOUT_DETECTED'];
        }

        return 'Periksa modul dan kabel terkait, lalu buka Serial Monitor 115200 baud. Sertakan kode error dan waktu kejadian saat melakukan pemeriksaan.';
    }

    /**
     * Return recommended one-click recovery command for a specific device log.
     *
     * @return array{action:string,target:?string,label:string,description:string,danger:bool}|null
     */
    public function recoveryAction(string $code, string $message = '', string $level = 'info'): ?array
    {
        $map = [
            'PUMP_MAX_RUNTIME' => [
                'action' => 'reset_pump_lock',
                'target' => 'pump',
                'label' => 'Matikan Pompa & Reset Lock',
                'description' => 'Mematikan relay pompa dan mereset safety timeout di firmware ESP32.',
                'danger' => false,
            ],
            'DOOR_LOCKOUT' => [
                'action' => 'reset_door_lockout',
                'target' => 'door',
                'label' => 'Reset Lockout Pintu',
                'description' => 'Menghapus lockout keypad/pintu dan memastikan posisi servo terkunci aman.',
                'danger' => false,
            ],
            'DHT_READ_FAILED' => [
                'action' => 'reinit_sensor',
                'target' => 'dht',
                'label' => 'Re-init Sensor DHT',
                'description' => 'Menginisialisasi ulang modul DHT22 dan meminta pembacaan suhu/kelembapan baru.',
                'danger' => false,
            ],
            'SOIL_SENSOR_INVALID' => [
                'action' => 'reinit_sensor',
                'target' => 'soil',
                'label' => 'Baca Ulang Sensor Tanah',
                'description' => 'Meminta ESP32 menguji ulang input ADC sensor tanah dan memperbarui telemetri.',
                'danger' => false,
            ],
            'ULTRASONIC_NO_ECHO' => [
                'action' => 'reinit_sensor',
                'target' => 'ultrasonic',
                'label' => 'Re-init HC-SR04',
                'description' => 'Menginisialisasi ulang pin TRIG/ECHO sensor jarak dan mengirim status baru.',
                'danger' => false,
            ],
            'SERVO_ATTACH_FAILED' => [
                'action' => 'reinit_sensor',
                'target' => 'servo',
                'label' => 'Re-attach Servo Pintu',
                'description' => 'Menginisialisasi ulang channel PWM servo pintu di ESP32.',
                'danger' => false,
            ],
            'WIFI_DISCONNECTED' => [
                'action' => 'ping_status',
                'target' => null,
                'label' => 'Ping & Sync ESP32',
                'description' => 'Mengirim ping untuk mengecek apakah ESP32 sudah kembali terhubung.',
                'danger' => false,
            ],
            'WIFI_WEAK_SIGNAL' => [
                'action' => 'ping_status',
                'target' => null,
                'label' => 'Uji Koneksi & RSSI',
                'description' => 'Meminta laporan RSSI dan status koneksi terbaru dari ESP32.',
                'danger' => false,
            ],
            'MQTT_DISCONNECTED' => [
                'action' => 'ping_status',
                'target' => null,
                'label' => 'Ping & Sync ESP32',
                'description' => 'Mengirim ping status ke broker MQTT untuk memastikan koneksi aktif.',
                'danger' => false,
            ],
            'DEVICE_OFFLINE' => [
                'action' => 'ping_status',
                'target' => null,
                'label' => 'Ping & Sync ESP32',
                'description' => 'Meminta ESP32 mengirim heartbeat dan telemetri terbaru.',
                'danger' => false,
            ],
            'BROWNOUT_DETECTED' => [
                'action' => 'safe_mode',
                'target' => null,
                'label' => 'Aktifkan Safe Mode',
                'description' => 'Mematikan pompa dan semua beban berat agar tegangan ESP32 stabil.',
                'danger' => true,
            ],
        ];

        if (isset($map[$code])) {
            return $map[$code];
        }

        if (str_contains(strtolower($message), 'brownout')) {
            return $map['BROWNOUT_DETECTED'];
        }

        if (in_array($level, ['error', 'critical', 'alert', 'emergency'], true)) {
            return [
                'action' => 'safe_mode',
                'target' => null,
                'label' => 'Safe Mode (Semua OFF)',
                'description' => 'Mematikan pompa, mengunci pintu, dan meminta laporan status terbaru.',
                'danger' => true,
            ];
        }

        return null;
    }

    /**
     * Global recovery actions always available in the Debug Center toolbar.
     *
     * @return array<int, array{action:string,target:?string,label:string,hint:string,tone:string,confirm:?string}>
     */
    public function globalRecoveryActions(): array
    {
        return [
            [
                'action' => 'ping_status',
                'target' => null,
                'label' => 'Ping & Sync Status',
                'hint' => 'Minta ESP32 kirim heartbeat & telemetri baru',
                'tone' => 'primary',
                'confirm' => null,
            ],
            [
                'action' => 'safe_mode',
                'target' => null,
                'label' => 'Safe Mode (Semua OFF)',
                'hint' => 'Matikan pompa, kunci pintu, ubah ke MANUAL',
                'tone' => 'dark',
                'confirm' => 'Aktifkan Safe Mode? Pompa akan dimatikan dan pintu dikunci.',
            ],
            [
                'action' => 'reset_pump_lock',
                'target' => 'pump',
                'label' => 'Reset Lock Pompa',
                'hint' => 'Reset pengaman timeout pompa di firmware',
                'tone' => 'soft',
                'confirm' => null,
            ],
            [
                'action' => 'reset_door_lockout',
                'target' => 'door',
                'label' => 'Reset Lockout Pintu',
                'hint' => 'Buka blokir lockout PIN pada pintu',
                'tone' => 'soft',
                'confirm' => null,
            ],
            [
                'action' => 'reinit_sensor',
                'target' => 'all',
                'label' => 'Re-init Semua Sensor',
                'hint' => 'Inisialisasi ulang DHT, tanah, cahaya & jarak',
                'tone' => 'soft',
                'confirm' => null,
            ],
            [
                'action' => 'restart',
                'target' => null,
                'label' => 'Restart ESP32',
                'hint' => 'Soft reboot perangkat ESP32 dari jarak jauh',
                'tone' => 'danger',
                'confirm' => 'Restart ESP32 sekarang? Koneksi akan terputus beberapa detik.',
            ],
        ];
    }

    /**
     * Compute overall device health score (0-100) and Wi-Fi signal label.
     *
     * @return array{score:int,label:string,tone:string,wifi_label:string,wifi_rssi:?int}
     */
    public function healthReport(?SensorReading $latest, bool $online, int $openErrors, int $openWarnings): array
    {
        $rssi = $latest?->wifi_rssi;
        $wifiLabel = 'Tidak ada';
        if ($rssi !== null) {
            $wifiLabel = match (true) {
                $rssi >= -55 => 'Sangat Kuat',
                $rssi >= -68 => 'Baik',
                $rssi >= -80 => 'Cukup',
                default => 'Lemah',
            };
        }

        $score = 100;
        if (!$online) {
            $score -= 45;
        }
        $score -= min(40, $openErrors * 18);
        $score -= min(15, $openWarnings * 6);
        if ($rssi !== null && $rssi <= -82) {
            $score -= 10;
        }
        $payload = $latest?->payload ?? [];
        if (($payload['soil_sensor'] ?? null) === 'ERROR') {
            $score -= 10;
        }
        if (($payload['dht_sensor'] ?? null) === 'ERROR') {
            $score -= 10;
        }
        if (!empty($payload['watering_lockout']) || !empty($payload['door_lockout'])) {
            $score -= 10;
        }
        $score = max(0, min(100, $score));

        if (!$online && !$latest) {
            return ['score' => 0, 'label' => 'Belum Terhubung', 'tone' => 'muted', 'wifi_label' => $wifiLabel, 'wifi_rssi' => $rssi];
        }

        $label = match (true) {
            !$online => 'Offline',
            $score >= 85 => 'Optimal',
            $score >= 60 => 'Perlu Perhatian',
            default => 'Kritis',
        };
        $tone = match (true) {
            !$online => 'muted',
            $score >= 85 => 'ok',
            $score >= 60 => 'warning',
            default => 'danger',
        };

        return [
            'score' => $score,
            'label' => $label,
            'tone' => $tone,
            'wifi_label' => $wifiLabel,
            'wifi_rssi' => $rssi,
        ];
    }

    /**
     * Quick non-blocking TCP check to see whether the configured MQTT broker port is reachable.
     *
     * @return array{reachable:bool,host:string,port:int,latency_ms:?int,error:?string}
     */
    public function probeMqttBroker(): array
    {
        $cfg = config('services.smarthome_mqtt');
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (int) ($cfg['port'] ?? 1883);

        if ((string) config('services.device.transport', 'hybrid') === 'http') {
            return [
                'reachable' => false,
                'host' => $host,
                'port' => $port,
                'latency_ms' => null,
                'error' => 'Mode HTTP Remote aktif',
            ];
        }

        $start = microtime(true);

        $socket = @fsockopen($host, $port, $errno, $errstr, 0.25);
        if ($socket) {
            fclose($socket);
            $latency = (int) round((microtime(true) - $start) * 1000);

            return [
                'reachable' => true,
                'host' => $host,
                'port' => $port,
                'latency_ms' => $latency,
                'error' => null,
            ];
        }

        return [
            'reachable' => false,
            'host' => $host,
            'port' => $port,
            'latency_ms' => null,
            'error' => trim((string) $errstr) ?: 'Connection refused',
        ];
    }
}

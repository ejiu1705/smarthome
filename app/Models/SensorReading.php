<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorReading extends Model
{
    protected $fillable = [
        'device_key',
        'temperature_c',
        'air_humidity',
        'soil_raw',
        'soil_percent',
        'light_raw',
        'light_percent',
        'distance_cm',
        'door_open',
        'motion_detected',
        'pump_on',
        'watering_mode',
        'wifi_rssi',
        'payload',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'door_open' => 'boolean',
            'motion_detected' => 'boolean',
            'pump_on' => 'boolean',
            'payload' => 'array',
            'recorded_at' => 'datetime',
            'temperature_c' => 'decimal:1',
            'air_humidity' => 'decimal:1',
            'soil_percent' => 'decimal:1',
            'light_percent' => 'decimal:1',
            'distance_cm' => 'decimal:1',
        ];
    }

    /**
     * True only when a real (non-demo) telemetry packet was received within $ttl seconds.
     */
    public static function isDeviceOnline(?self $latest, ?int $ttl = null): bool
    {
        if (!$latest || !$latest->recorded_at) {
            return false;
        }

        if (!empty(($latest->payload ?? [])['demo'])) {
            return false;
        }

        $ttl = $ttl ?? (int) config('services.device.online_ttl', 90);
        $now = now();

        return $latest->recorded_at->greaterThan($now->copy()->subSeconds($ttl))
            && $latest->recorded_at->lessThanOrEqualTo($now->copy()->addSeconds(60));
    }
}

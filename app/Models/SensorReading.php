<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorReading extends Model
{
    protected $fillable = ['device_key', 'temperature_c', 'air_humidity', 'soil_raw', 'soil_percent', 'light_raw', 'light_percent', 'distance_cm', 'door_open', 'motion_detected', 'pump_on', 'watering_mode', 'wifi_rssi', 'payload', 'recorded_at'];
    protected function casts(): array { return ['door_open' => 'boolean', 'motion_detected' => 'boolean', 'pump_on' => 'boolean', 'payload' => 'array', 'recorded_at' => 'datetime', 'temperature_c' => 'decimal:1', 'air_humidity' => 'decimal:1', 'soil_percent' => 'decimal:1', 'light_percent' => 'decimal:1', 'distance_cm' => 'decimal:1']; }
}
<?php

namespace Database\Seeders;

use App\Models\AutomationRule;
use App\Models\Device;
use App\Models\SensorReading;
use App\Models\SmartLamp;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@smarthome.test'],
            [
                'name' => 'Demo SmartHome',
                'phone' => '081234567890',
                'password' => Hash::make('password'),
            ]
        );

        Device::ensureDefaultForUser($user);
        AutomationRule::ensureDefaultsForUser($user);
        SmartLamp::ensureDefaultsForUser($user);

        if (!SensorReading::exists()) {
            SensorReading::create([
                'device_key' => 'esp32-main',
                'temperature_c' => 28.4,
                'air_humidity' => 68.0,
                'soil_raw' => 1850,
                'soil_percent' => 46.0,
                'light_raw' => 760,
                'light_percent' => 61.0,
                'distance_cm' => 48.0,
                'door_open' => false,
                'motion_detected' => false,
                'pump_on' => false,
                'watering_mode' => 'AUTO',
                'wifi_rssi' => -54,
                'payload' => [
                    'demo' => true,
                    'soil_sensor' => 'OK',
                    'dht_sensor' => 'OK',
                    'source' => 'seed-preview',
                ],
                'recorded_at' => now()->subSeconds(20),
            ]);
        }
    }
}

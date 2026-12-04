<?php

namespace Database\Seeders;

use App\Models\AutomationRule;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(['email' => 'demo@smarthome.test'], ['name' => 'Demo SmartHome', 'phone' => '081234567890', 'password' => Hash::make('password')]);
        foreach ([
            ['rule_key'=>'auto_watering','name'=>'Penyiraman otomatis','description'=>'Aktifkan pompa saat tanah melewati ambang kering.','enabled'=>true,'config'=>['soil_threshold'=>35]],
            ['rule_key'=>'door_auto_close','name'=>'Tutup pintu otomatis','description'=>'Tutup kembali pintu setelah akses berhasil dan timer selesai.','enabled'=>true,'config'=>['close_after_seconds'=>5]],
            ['rule_key'=>'pump_safety','name'=>'Pengaman pompa','description'=>'Matikan pompa ketika sensor tidak valid atau durasi maksimum tercapai.','enabled'=>true,'config'=>['max_runtime_seconds'=>15]],
        ] as $rule) AutomationRule::firstOrCreate(['user_id'=>$user->id,'rule_key'=>$rule['rule_key']], $rule);
        if (!SensorReading::exists()) SensorReading::create([
            'device_key'=>'esp32-main','temperature_c'=>28.4,'air_humidity'=>68.0,'soil_raw'=>1850,'soil_percent'=>46.0,'light_raw'=>760,'light_percent'=>61.0,'distance_cm'=>null,'door_open'=>false,'motion_detected'=>false,'pump_on'=>false,'watering_mode'=>'AUTO','wifi_rssi'=>-54,'payload'=>['demo'=>true,'soil_sensor'=>'OK','dht_sensor'=>'OK','source'=>'seed-preview'],'recorded_at'=>now()->subSeconds(20)
        ]);
    }
}
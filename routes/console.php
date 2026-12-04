<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('smarthome:status', function () {
    $this->info('SmartHome app ready. MQTT listener: php artisan smarthome:mqtt-listen');
})->purpose('Show SmartHome integration quick status');
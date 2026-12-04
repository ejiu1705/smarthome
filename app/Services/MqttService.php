<?php

namespace App\Services;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Throwable;

class MqttService
{
    public function publish(string $topic, array $payload, int $qos = 1, bool $retain = false): void
    {
        $cfg = config('services.smarthome_mqtt');
        $client = new MqttClient($cfg['host'], $cfg['port'], $cfg['client_id'].'-'.bin2hex(random_bytes(3)));
        $settings = (new ConnectionSettings())->setConnectTimeout(5)->setKeepAliveInterval(30);
        if (!empty($cfg['username'])) $settings = $settings->setUsername($cfg['username'])->setPassword($cfg['password'] ?? null);
        if (!empty($cfg['tls'])) $settings = $settings->setUseTls(true);
        try {
            $client->connect($settings, true);
            $client->publish($topic, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $qos, $retain);
            if ($qos > 0) $client->loop(true, true);
            $client->disconnect();
        } catch (Throwable $e) {
            try { $client->disconnect(); } catch (Throwable) {}
            throw $e;
        }
    }

    public function publishCommand(array $payload): void
    {
        $this->publish(config('services.smarthome_mqtt.command_topic'), $payload, 1, false);
    }
}
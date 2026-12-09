<?php

return [
    'smarthome_mqtt' => [
        'host' => env('MQTT_HOST', '127.0.0.1'),
        'port' => (int) env('MQTT_PORT', 1883),
        'username' => env('MQTT_USERNAME'),
        'password' => env('MQTT_PASSWORD'),
        'client_id' => env('MQTT_CLIENT_ID', 'smarthome-web'),
        'tls' => (bool) env('MQTT_TLS', false),
        'topic_prefix' => trim(env('MQTT_TOPIC_PREFIX', 'smarthome/home'), '/'),
        'telemetry_topic' => env('MQTT_TELEMETRY_TOPIC', 'smarthome/home/telemetry'),
        'status_topic' => env('MQTT_STATUS_TOPIC', 'smarthome/home/status'),
        'log_topic' => env('MQTT_LOG_TOPIC', 'smarthome/home/log'),
        'ack_topic' => env('MQTT_ACK_TOPIC', 'smarthome/home/ack'),
        'command_topic' => env('MQTT_COMMAND_TOPIC', 'smarthome/home/cmd'),
    ],
    'device' => [
        'token' => env('IOT_DEVICE_TOKEN'),
        'transport' => env('IOT_COMMAND_TRANSPORT', 'hybrid'), // hybrid | http | mqtt_only
        'online_ttl' => (int) env('DEVICE_ONLINE_TTL', 90),
        'allow_registration' => filter_var(env('ALLOW_REGISTRATION', true), FILTER_VALIDATE_BOOLEAN),
        'retention_telemetry_days' => (int) env('RETENTION_TELEMETRY_DAYS', 14),
        'retention_logs_days' => (int) env('RETENTION_LOGS_DAYS', 30),
    ],
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    ],
];

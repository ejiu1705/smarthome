<?php

namespace Tests\Feature;

use App\Models\AutomationRule;
use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\User;
use App\Services\MqttService;
use App\Services\TelemetryIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class DebugRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::create([
            'name' => 'Test Owner',
            'email' => 'owner@smarthome.test',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_debug_page_filters_and_search_work(): void
    {
        $user = $this->createUser();

        DeviceLog::create([
            'device_key' => 'esp32-main',
            'level' => 'error',
            'module' => 'soil_sensor',
            'code' => 'SOIL_SENSOR_INVALID',
            'message' => 'Soil reading out of range',
            'occurred_at' => now(),
        ]);

        DeviceLog::create([
            'device_key' => 'esp32-main',
            'level' => 'warning',
            'module' => 'pump',
            'code' => 'PUMP_MAX_RUNTIME',
            'message' => 'Pump stopped by safety timer',
            'occurred_at' => now()->subMinute(),
            'resolved_at' => now(),
            'resolved_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/debug?q=soil&status=open')
            ->assertOk()
            ->assertSee('SOIL_SENSOR_INVALID')
            ->assertSee('Baca Ulang Sensor Tanah')
            ->assertDontSee('Pump stopped by safety timer');
    }

    public function test_user_can_resolve_reopen_and_clear_resolved_logs(): void
    {
        $user = $this->createUser();

        $log1 = DeviceLog::create([
            'device_key' => 'esp32-main',
            'level' => 'error',
            'module' => 'dht',
            'code' => 'DHT_READ_FAILED',
            'message' => 'Failed reading DHT22',
            'occurred_at' => now(),
        ]);

        $log2 = DeviceLog::create([
            'device_key' => 'esp32-main',
            'level' => 'warning',
            'module' => 'door',
            'code' => 'DOOR_LOCKOUT',
            'message' => 'Too many wrong PINs',
            'occurred_at' => now(),
        ]);

        $this->actingAs($user)
            ->patch(route('debug.logs.resolve', $log1), ['resolution_note' => 'Kabel DHT diperbaiki'])
            ->assertRedirect();

        $log1->refresh();
        $this->assertNotNull($log1->resolved_at);
        $this->assertSame($user->id, $log1->resolved_by);
        $this->assertSame('Kabel DHT diperbaiki', $log1->resolution_note);

        // Reopen log1
        $this->actingAs($user)
            ->patch(route('debug.logs.resolve', $log1), ['reopen' => 1])
            ->assertRedirect();
        $this->assertNull($log1->fresh()->resolved_at);

        // Resolve log1 again and clear resolved logs; log2 must remain
        $this->actingAs($user)->patch(route('debug.logs.resolve', $log1))->assertRedirect();
        $this->actingAs($user)->delete(route('debug.logs.clear-resolved'))->assertRedirect();

        $this->assertDatabaseMissing('device_logs', ['id' => $log1->id]);
        $this->assertDatabaseHas('device_logs', ['id' => $log2->id]);
    }

    public function test_recovery_command_publishes_mqtt_and_records_command(): void
    {
        $user = $this->createUser();

        $mock = Mockery::mock(MqttService::class);
        $mock->shouldReceive('publishCommand')
            ->once()
            ->with(Mockery::on(fn (array $payload) => ($payload['device'] ?? null) === 'system'
                && ($payload['action'] ?? null) === 'reset_pump_lock'
                && ($payload['target'] ?? null) === 'pump'
                && ($payload['source'] ?? null) === 'web-debug'));
        $this->app->instance(MqttService::class, $mock);

        $this->actingAs($user)
            ->post(route('debug.recover'), [
                'action' => 'reset_pump_lock',
                'target' => 'pump',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $cmd = DeviceCommand::latest()->first();
        $this->assertNotNull($cmd);
        $this->assertSame('system.reset_pump_lock', $cmd->action);
        $this->assertSame('published', $cmd->status);
    }

    public function test_recovery_command_handles_mqtt_failure_gracefully(): void
    {
        config(['services.device.transport' => 'mqtt_only']);
        $user = $this->createUser();

        $mock = Mockery::mock(MqttService::class);
        $mock->shouldReceive('publishCommand')
            ->once()
            ->andThrow(new RuntimeException('Broker unreachable'));
        $this->app->instance(MqttService::class, $mock);

        $this->actingAs($user)
            ->post(route('debug.recover'), ['action' => 'safe_mode'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $cmd = DeviceCommand::latest()->first();
        $this->assertNotNull($cmd);
        $this->assertSame('failed', $cmd->status);
        $this->assertSame('Broker unreachable', $cmd->error_message);
    }

    public function test_hybrid_remote_http_control_cycle_end_to_end(): void
    {
        config([
            'services.device.token' => 'esp32-remote-token',
            'services.device.transport' => 'hybrid',
        ]);
        $user = $this->createUser();

        // Simulate MQTT broker offline: hybrid mode must queue commands for ESP32 HTTP polling
        $mock = Mockery::mock(MqttService::class);
        $mock->shouldReceive('publishCommand')->andThrow(new RuntimeException('No Mosquitto'));
        $this->app->instance(MqttService::class, $mock);

        // 1. User sends remote commands from web UI
        $this->actingAs($user)
            ->post(route('devices.command'), ['device' => 'door', 'action' => 'open'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->post(route('devices.command'), ['device' => 'led', 'action' => 'on'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(2, DeviceCommand::where('status', 'queued')->count());

        // 2. ESP32 polls pending commands over HTTP
        $poll = $this->withHeaders(['X-Device-Token' => 'esp32-remote-token'])
            ->getJson('/api/v1/device/commands?device_id=esp32-main')
            ->assertOk()
            ->json();

        $this->assertCount(2, $poll['commands']);
        $this->assertSame('door', $poll['commands'][0]['device']);
        $this->assertSame('open', $poll['commands'][0]['action']);
        $this->assertSame('led', $poll['commands'][1]['device']);
        $this->assertSame('on', $poll['commands'][1]['action']);

        // 3. Second poll returns empty (no duplicate execution)
        $this->withHeaders(['X-Device-Token' => 'esp32-remote-token'])
            ->getJson('/api/v1/device/commands?device_id=esp32-main')
            ->assertOk()
            ->assertJsonCount(0, 'commands');

        // 4. ESP32 sends ACK back to server
        $reqId = $poll['commands'][0]['request_id'];
        $this->withHeaders(['X-Device-Token' => 'esp32-remote-token'])
            ->postJson('/api/v1/device/ack', [
                'device_id' => 'esp32-main',
                'request_id' => $reqId,
                'accepted' => true,
                'message' => 'Pintu utama dibuka',
            ])
            ->assertOk()
            ->assertJson(['acknowledged' => true, 'status' => 'acknowledged']);

        $this->assertDatabaseHas('device_commands', [
            'request_id' => $reqId,
            'status' => 'acknowledged',
        ]);

        // 5. Telemetry POST also piggybacks pending commands immediately
        $this->actingAs($user)
            ->post(route('devices.command'), ['device' => 'buzzer', 'action' => 'beep'])
            ->assertRedirect();

        $telResp = $this->withHeaders(['X-Device-Token' => 'esp32-remote-token'])
            ->postJson('/api/v1/device/telemetry', [
                'device_id' => 'esp32-main',
                'temperature_c' => 28.9,
                'air_humidity_percent' => 64.0,
                'soil_raw' => 1800,
                'soil_percent' => 48.0,
                'door_open' => true,
                'led_on' => true,
                'wifi_rssi' => -50,
            ])
            ->assertStatus(202)
            ->json();

        $this->assertCount(1, $telResp['pending_commands']);
        $this->assertSame('buzzer', $telResp['pending_commands'][0]['device']);
        $this->assertSame('beep', $telResp['pending_commands'][0]['action']);

        // 6. Boot config sync endpoint works
        AutomationRule::create([
            'user_id' => $user->id,
            'rule_key' => 'auto_watering',
            'name' => 'Auto Watering',
            'enabled' => true,
            'config' => ['soil_threshold' => 40],
        ]);

        $this->withHeaders(['X-Device-Token' => 'esp32-remote-token'])
            ->getJson('/api/v1/device/config')
            ->assertOk()
            ->assertJsonPath('rules.auto_watering.config.soil_threshold', 40);
    }

    public function test_new_user_registration_seeds_default_automation_rules_and_pagination_renders_cleanly(): void
    {
        $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@smarthome.test',
            'phone' => '08123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'baru@smarthome.test')->firstOrFail();
        $this->assertSame(3, $user->automationRules()->count());

        $this->actingAs($user)
            ->get('/automation')
            ->assertOk()
            ->assertSee('Penyiraman otomatis')
            ->assertSee('Tutup pintu otomatis')
            ->assertSee('Pengaman pompa');

        // Create 22 logs to trigger custom pagination (20 per page)
        for ($i = 1; $i <= 22; $i++) {
            DeviceLog::create([
                'device_key' => 'esp32-main',
                'level' => 'info',
                'module' => 'system',
                'code' => 'PING_'.$i,
                'message' => 'Heartbeat '.$i,
                'occurred_at' => now()->subMinutes($i),
            ]);
        }

        $this->actingAs($user)
            ->get('/debug')
            ->assertOk()
            ->assertSee('sh-pagination')
            ->assertSee('Halaman 1 dari 2');
    }

    public function test_http_fallback_device_log_endpoint_stores_diagnostic_suggestion(): void
    {
        config(['services.device.token' => 'test-secret-token']);

        $this->withHeaders(['X-Device-Token' => 'test-secret-token'])
            ->postJson('/api/v1/device/log', [
                'device_id' => 'esp32-main',
                'level' => 'error',
                'module' => 'soil_sensor',
                'code' => 'SOIL_SENSOR_INVALID',
                'message' => 'Raw ADC stuck at 4095',
                'context' => ['raw' => 4095],
            ])
            ->assertStatus(202)
            ->assertJson(['accepted' => true]);

        $log = DeviceLog::first();
        $this->assertNotNull($log);
        $this->assertSame('SOIL_SENSOR_INVALID', $log->code);
        $this->assertStringContainsString('ADC ESP32', $log->suggestion);
    }

    public function test_telemetry_auto_anomaly_detection_and_auto_heal(): void
    {
        $ingestion = app(TelemetryIngestionService::class);

        // Abnormal soil reading triggers automatic SOIL_SENSOR_INVALID log
        $ingestion->handle([
            'device_id' => 'esp32-main',
            'temperature_c' => 28.5,
            'air_humidity_percent' => 65.0,
            'soil_raw' => 4095,
            'soil_percent' => 0,
            'wifi_rssi' => -55,
        ], 'mqtt');

        $log = DeviceLog::where('code', 'SOIL_SENSOR_INVALID')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->resolved_at);

        // Fresh healthy reading automatically resolves the open soil anomaly
        $ingestion->handle([
            'device_id' => 'esp32-main',
            'temperature_c' => 28.6,
            'air_humidity_percent' => 64.0,
            'soil_raw' => 1850,
            'soil_percent' => 47.0,
            'wifi_rssi' => -54,
        ], 'mqtt');

        $log->refresh();
        $this->assertNotNull($log->resolved_at);
        $this->assertStringContainsString('Auto-resolved', (string) $log->resolution_note);
    }

    public function test_debug_simulator_and_diagnostic_export_work(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('debug.simulate'), ['scenario' => 'soil_error'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('device_logs', ['code' => 'SOIL_SENSOR_INVALID']);

        $response = $this->actingAs($user)->get(route('debug.export'));
        $response->assertOk();
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));
        $json = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('health', $json);
        $this->assertArrayHasKey('mqtt_broker', $json);
        $this->assertArrayHasKey('recent_logs', $json);
    }

    public function test_automation_timers_and_activity_retry_work(): void
    {
        $user = $this->createUser();
        $rule = AutomationRule::create([
            'user_id' => $user->id,
            'rule_key' => 'pump_safety',
            'name' => 'Pengaman pompa',
            'enabled' => true,
            'config' => ['max_runtime_seconds' => 15],
        ]);

        $mock = Mockery::mock(MqttService::class);
        $mock->shouldReceive('publishCommand')->twice();
        $this->app->instance(MqttService::class, $mock);

        $this->actingAs($user)
            ->patch(route('automation.update', $rule), [
                'enabled' => 1,
                'max_runtime_seconds' => 45,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(45, $rule->fresh()->config['max_runtime_seconds']);

        $failed = DeviceCommand::create([
            'user_id' => $user->id,
            'device_key' => 'esp32-main',
            'action' => 'led.on',
            'payload' => ['device' => 'led', 'action' => 'on'],
            'status' => 'failed',
            'request_id' => '00000000-0000-0000-0000-000000000001',
            'error_message' => 'Timeout',
        ]);

        $this->actingAs($user)
            ->post(route('activity.retry', $failed))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(2, DeviceCommand::where('action', 'led.on')->count());
    }
}

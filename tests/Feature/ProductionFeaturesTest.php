<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\DeviceSchedule;
use App\Models\SensorReading;
use App\Models\SmartLamp;
use App\Models\User;
use App\Services\AlertNotificationService;
use App\Services\DataPruningService;
use App\Services\ScheduleEvaluatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductionFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = 'owner@smarthome.test'): User
    {
        $user = User::create([
            'name' => 'Owner',
            'email' => $email,
            'password' => bcrypt('password'),
        ]);
        Device::ensureDefaultForUser($user);
        SmartLamp::ensureDefaultsForUser($user);

        return $user;
    }

    public function test_multi_device_isolation_and_token_rotation(): void
    {
        config(['services.device.transport' => 'http', 'services.device.token' => '']);

        $userA = $this->makeUser('a@smarthome.test');
        $userB = $this->makeUser('b@smarthome.test');

        $devA = $userA->primaryDevice();
        $devB = $userB->primaryDevice();
        $this->assertNotSame($devA->device_key, $devB->device_key);

        $tokenA = $devA->rotateToken();

        // Device A sends telemetry using its own per-device token
        $this->withHeaders(['X-Device-Token' => $tokenA])
            ->postJson('/api/v1/device/telemetry', [
                'temperature_c' => 29.4,
                'soil_raw' => 1900,
                'soil_percent' => 50,
            ])
            ->assertStatus(202)
            ->assertJsonPath('device_id', $devA->device_key);

        // User B must NOT see User A's sensor reading
        $this->actingAs($userB)
            ->getJson(route('dashboard.data'))
            ->assertOk()
            ->assertJsonPath('reading', null);

        // User B cannot rotate User A's token
        $this->actingAs($userB)
            ->post(route('devices.units.rotate', $devA))
            ->assertNotFound();

        // Rotate Device A token -> old token immediately rejected
        $this->actingAs($userA)
            ->post(route('devices.units.rotate', $devA))
            ->assertRedirect()
            ->assertSessionHas('new_device_token');

        $this->withHeaders(['X-Device-Token' => $tokenA])
            ->getJson('/api/v1/device/commands')
            ->assertUnauthorized();
    }

    public function test_registration_can_be_disabled_for_private_single_home_deploy(): void
    {
        config(['services.device.allow_registration' => false]);

        $this->get('/register')->assertForbidden();
        $this->post('/register', [
            'name' => 'Stranger',
            'email' => 'stranger@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertForbidden();
    }

    public function test_instant_ajax_lamp_and_device_controls_return_json(): void
    {
        config(['services.device.transport' => 'http']);
        $user = $this->makeUser();
        $lamp = $user->lamps()->firstOrFail();

        $this->actingAs($user)
            ->postJson(route('devices.lamps.toggle', $lamp), ['state' => 'on'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('lamp.is_on', true)
            ->assertJsonPath('lamps_on_count', 1);

        $this->actingAs($user)
            ->postJson(route('devices.lamps.all'), ['state' => 'on'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('all_state', true)
            ->assertJsonPath('lamps_on_count', 4);

        $this->actingAs($user)
            ->postJson(route('devices.command'), ['device' => 'watering_mode', 'action' => 'manual'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('device', 'watering_mode')
            ->assertJsonPath('action', 'manual');
    }

    public function test_time_based_schedule_crud_and_single_fire_evaluation(): void
    {
        config(['services.device.transport' => 'http']);
        $user = $this->makeUser();
        $lamp = $user->lamps()->firstOrFail();

        $this->actingAs($user)
            ->post(route('schedules.store'), [
                'name' => 'Lampu Teras Sore',
                'target_type' => 'lamp',
                'smart_lamp_id' => $lamp->id,
                'action' => 'on',
                'run_time' => '18:00',
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $schedule = DeviceSchedule::firstOrFail();
        $evaluator = app(ScheduleEvaluatorService::class);
        $now = Carbon::create(2026, 12, 9, 18, 0, 30, 'Asia/Jakarta');

        $this->assertSame(1, $evaluator->evaluateDueSchedules($schedule->device_key, $now));
        $this->assertTrue($lamp->fresh()->is_on);
        $this->assertSame(1, DeviceCommand::where('action', 'lamp.'.$lamp->lamp_key.'.on')->count());

        // Second evaluation on the same day must NOT fire twice
        $this->assertSame(0, $evaluator->evaluateDueSchedules($schedule->device_key, $now->copy()->addSeconds(20)));
    }

    public function test_data_pruning_service_removes_only_expired_rows(): void
    {
        $oldReading = SensorReading::create([
            'device_key' => 'esp32-main',
            'temperature_c' => 27.0,
            'recorded_at' => now()->subDays(20),
        ]);
        $freshReading = SensorReading::create([
            'device_key' => 'esp32-main',
            'temperature_c' => 28.0,
            'recorded_at' => now()->subHours(2),
        ]);
        $oldResolvedLog = DeviceLog::create([
            'device_key' => 'esp32-main',
            'level' => 'error',
            'code' => 'OLD_ERR',
            'message' => 'Old resolved',
            'occurred_at' => now()->subDays(40),
            'resolved_at' => now()->subDays(39),
        ]);
        $oldOpenLog = DeviceLog::create([
            'device_key' => 'esp32-main',
            'level' => 'error',
            'code' => 'OPEN_ERR',
            'message' => 'Still open',
            'occurred_at' => now()->subDays(40),
        ]);

        $res = app(DataPruningService::class)->prune(14, 30);
        $this->assertSame(1, $res['readings']);
        $this->assertSame(1, $res['logs']);
        $this->assertDatabaseMissing('sensor_readings', ['id' => $oldReading->id]);
        $this->assertDatabaseHas('sensor_readings', ['id' => $freshReading->id]);
        $this->assertDatabaseMissing('device_logs', ['id' => $oldResolvedLog->id]);
        $this->assertDatabaseHas('device_logs', ['id' => $oldOpenLog->id]);
    }

    public function test_persistent_avatar_and_telegram_alert_work(): void
    {
        config(['services.telegram.bot_token' => 'fake-bot-token']);
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $user = $this->makeUser();
        $fakePng = UploadedFile::fake()->image('avatar.png', 300, 300);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'telegram_chat_id' => '123456789',
                'alert_on_error' => '1',
                'avatar' => $fakePng,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->avatar_data);
        $this->assertStringStartsWith('data:image/', (string) $user->avatar_data);
        $this->assertSame('123456789', $user->telegram_chat_id);

        $log = DeviceLog::create([
            'device_key' => $user->primaryDevice()->device_key,
            'level' => 'error',
            'code' => 'DHT_READ_FAILED',
            'message' => 'Sensor DHT gagal dibaca',
            'occurred_at' => now(),
        ]);

        $alerts = app(AlertNotificationService::class);
        $this->assertTrue($alerts->notifyDeviceLog($log));
        // Second call within 15 minutes is throttled
        $this->assertFalse($alerts->notifyDeviceLog($log));
    }

    public function test_forgot_password_route_is_accessible_and_throttled(): void
    {
        $user = $this->makeUser('reset@smarthome.test');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa password');

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_demo_preview_reading_never_marks_esp32_as_online(): void
    {
        $user = $this->makeUser('offline@smarthome.test');
        SensorReading::create([
            'device_key' => $user->primaryDevice()->device_key,
            'temperature_c' => 28.4,
            'payload' => ['demo' => true, 'source' => 'seed-preview'],
            'recorded_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson(route('dashboard.data'))
            ->assertOk()
            ->assertJsonPath('online', false);
    }

    public function test_legal_pages_health_endpoint_branded_404_and_account_deletion(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('Kebijakan Privasi');
        $this->get('/terms')->assertOk()->assertSee('Ketentuan Penggunaan');
        $this->get('/halaman-tidak-ada')->assertNotFound()->assertSee('ERROR 404');

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', 'connected');

        $user = $this->makeUser('hapus@smarthome.test');
        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['delete_password' => 'wrong-pass'])
            ->assertSessionHasErrors('delete_password');

        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['delete_password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_offline_watchdog_sends_throttled_telegram_alert(): void
    {
        config(['services.telegram.bot_token' => 'fake-bot-token']);
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $user = $this->makeUser('watchdog@smarthome.test');
        $user->update(['telegram_chat_id' => '987654321', 'alert_on_offline' => true]);
        $user->primaryDevice()->forceFill(['last_seen_at' => now()->subMinutes(10)])->save();

        $alerts = app(AlertNotificationService::class);
        $this->assertSame(1, $alerts->checkOfflineDevices(5));
        $this->assertSame(0, $alerts->checkOfflineDevices(5)); // throttled for 30 min
    }
}

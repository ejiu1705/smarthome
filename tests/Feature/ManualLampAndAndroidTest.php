<?php

namespace Tests\Feature;

use App\Models\SmartLamp;
use App\Models\User;
use App\Services\MqttService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ManualLampAndAndroidTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        $user = User::create([
            'name' => 'Owner Lampu',
            'email' => 'lampu@smarthome.test',
            'password' => bcrypt('password'),
        ]);
        SmartLamp::ensureDefaultsForUser($user);

        return $user;
    }

    public function test_manual_lamps_work_without_any_sensor_and_sync_to_esp32(): void
    {
        config([
            'services.device.token' => 'lamp-test-token',
            'services.device.transport' => 'hybrid',
        ]);

        $mock = Mockery::mock(MqttService::class);
        $mock->shouldReceive('publishCommand')->andThrow(new RuntimeException('No broker'));
        $this->app->instance(MqttService::class, $mock);

        $user = $this->createUser();
        $this->assertSame(4, $user->lamps()->count());

        $lamp1 = $user->lamps()->where('lamp_key', 'lamp_1')->firstOrFail();

        // 1. Toggle single lamp ON without any sensor readings in DB
        $this->actingAs($user)
            ->post(route('devices.lamps.toggle', $lamp1), ['state' => 'on'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($lamp1->fresh()->is_on);

        // 2. ESP32 pulls pending command and receives exact GPIO pin
        $poll = $this->withHeaders(['X-Device-Token' => 'lamp-test-token'])
            ->getJson('/api/v1/device/commands?device_id=esp32-main')
            ->assertOk()
            ->json();

        $this->assertCount(1, $poll['commands']);
        $this->assertSame('lamp', $poll['commands'][0]['device']);
        $this->assertSame('on', $poll['commands'][0]['action']);
        $this->assertSame(2, $poll['commands'][0]['pin']);

        // 3. Master switch turns ALL lamps ON, then OFF
        $this->actingAs($user)
            ->post(route('devices.lamps.all'), ['state' => 'on'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(4, $user->lamps()->where('is_on', true)->count());

        $this->actingAs($user)
            ->post(route('devices.lamps.all'), ['state' => 'off'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(0, $user->lamps()->where('is_on', true)->count());

        // 4. Add custom lamp on safe GPIO 23, reject unsafe flash GPIO 6 and duplicate GPIO 2
        $this->actingAs($user)
            ->post(route('devices.lamps.store'), [
                'name' => 'Lampu Dapur',
                'room' => 'Indoor',
                'gpio_pin' => 6,
            ])
            ->assertSessionHasErrors('gpio_pin');

        $this->actingAs($user)
            ->post(route('devices.lamps.store'), [
                'name' => 'Lampu Duplikat',
                'room' => 'Indoor',
                'gpio_pin' => 2,
            ])
            ->assertSessionHasErrors('gpio_pin');

        $this->actingAs($user)
            ->post(route('devices.lamps.store'), [
                'name' => 'Lampu Dapur',
                'room' => 'Indoor',
                'gpio_pin' => 23,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $kitchen = $user->lamps()->where('name', 'Lampu Dapur')->firstOrFail();
        $this->assertSame(23, $kitchen->gpio_pin);

        // 5. ESP32 boot config returns all manual lamps
        $cfg = $this->withHeaders(['X-Device-Token' => 'lamp-test-token'])
            ->getJson('/api/v1/device/config')
            ->assertOk()
            ->json();

        $this->assertCount(5, $cfg['lamps']);

        // 6. Delete custom lamp cleanly
        $this->actingAs($user)
            ->delete(route('devices.lamps.destroy', $kitchen))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('smart_lamps', ['id' => $kitchen->id]);
    }

    public function test_android_pwa_manifest_icons_and_offline_page_exist(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);
        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['shortcuts']);
        $this->assertFileExists(public_path('assets/icons/icon-192.png'));
        $this->assertFileExists(public_path('assets/icons/icon-512.png'));
        $this->assertFileExists(public_path('assets/icons/icon-maskable-512.png'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(base_path('capacitor.config.json'));
    }
}

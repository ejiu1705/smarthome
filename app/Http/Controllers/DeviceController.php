<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Models\SmartLamp;
use App\Services\CommandDispatchService;
use App\Services\DiagnosticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request, DiagnosticsService $diagnostics): View
    {
        $user = $request->user();
        $devices = $user->devices()->orderBy('id')->get();
        if ($devices->isEmpty()) {
            $devices = collect([Device::ensureDefaultForUser($user)['device']]);
        }
        $primaryDevice = $devices->first();
        $deviceKeys = $devices->pluck('device_key')->all();

        $lamps = $user->lamps()->orderBy('id')->get();
        if ($lamps->isEmpty()) {
            SmartLamp::ensureDefaultsForUser($user);
            $lamps = $user->lamps()->orderBy('id')->get();
        }
        $latest = SensorReading::whereIn('device_key', $deviceKeys)->latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at?->greaterThan(now()->subSeconds((int) config('services.device.online_ttl', 90)));
        $logAgg = DeviceLog::whereIn('device_key', $deviceKeys)
            ->whereNull('resolved_at')
            ->selectRaw("SUM(CASE WHEN level IN ('error','critical','alert','emergency') THEN 1 ELSE 0 END) as err_cnt, SUM(CASE WHEN level = 'warning' THEN 1 ELSE 0 END) as warn_cnt")
            ->first();
        $health = $diagnostics->healthReport($latest, (bool) $online, (int) ($logAgg->err_cnt ?? 0), (int) ($logAgg->warn_cnt ?? 0));
        $brokerStatus = $diagnostics->probeMqttBroker();
        $queuedCount = DeviceCommand::whereIn('device_key', $deviceKeys)->where('status', 'queued')->where('created_at', '>=', now()->subMinutes(10))->count();
        $recentCommands = $user->commands()->latest()->limit(6)->get();
        $transportMode = (string) config('services.device.transport', 'hybrid');

        return view('pages.devices', compact(
            'primaryDevice',
            'devices',
            'lamps',
            'latest',
            'online',
            'health',
            'brokerStatus',
            'queuedCount',
            'recentCommands',
            'transportMode'
        ));
    }

    public function command(Request $request, CommandDispatchService $dispatcher): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'device' => ['required', 'in:door,pump,watering_mode,led,buzzer'],
            'action' => ['required', 'string', 'in:open,close,on,off,auto,manual,toggle,beep'],
            'value' => ['nullable'],
        ]);

        $invalidMessage = match (true) {
            $data['device'] === 'door' && !in_array($data['action'], ['open', 'close'], true) => 'Perintah pintu tidak valid.',
            $data['device'] === 'pump' && !in_array($data['action'], ['on', 'off'], true) => 'Perintah pompa tidak valid.',
            $data['device'] === 'watering_mode' && !in_array($data['action'], ['auto', 'manual'], true) => 'Mode penyiraman tidak valid.',
            $data['device'] === 'led' && !in_array($data['action'], ['on', 'off', 'toggle'], true) => 'Perintah LED tidak valid.',
            $data['device'] === 'buzzer' && !in_array($data['action'], ['on', 'off', 'beep'], true) => 'Perintah buzzer tidak valid.',
            default => null,
        };
        if ($invalidMessage) {
            return $this->respond($request, false, $invalidMessage, 422);
        }

        $primaryDevice = $request->user()->primaryDevice();
        $deviceKey = $primaryDevice->device_key;

        if ($data['device'] === 'pump' && $data['action'] === 'on') {
            $latest = SensorReading::where('device_key', $deviceKey)->latest('recorded_at')->first();
            if (((($latest?->payload ?? [])['soil_sensor'] ?? null) === 'ERROR') || ((($latest?->payload ?? [])['watering_lockout'] ?? false))) {
                return $this->respond($request, false, 'Pompa ditolak: sensor tanah bermasalah atau safety lock aktif.', 422);
            }
        }

        $result = $dispatcher->dispatch(
            $request->user(),
            $data['device'].'.'.$data['action'],
            [
                'device' => $data['device'],
                'action' => $data['action'],
                'value' => $data['value'] ?? null,
                'source' => 'web',
            ],
            is_scalar($data['value'] ?? null) ? (string) $data['value'] : null,
            $deviceKey
        );

        if (!$result['delivered']) {
            return $this->respond($request, false, 'Gagal mengirim perintah via MQTT: '.$result['error'], 503);
        }

        $msg = $result['transport'] === 'mqtt'
            ? 'Perintah dikirim langsung ke ESP32 via MQTT.'
            : 'Perintah masuk antrean kontrol jarak jauh (HTTP ESP32).';

        return $this->respond($request, true, $msg, 200, [
            'device' => $data['device'],
            'action' => $data['action'],
            'transport' => $result['transport'],
        ]);
    }

    public function storeDevice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        if ($request->user()->devices()->count() >= 5) {
            return back()->with('error', 'Maksimal 5 perangkat ESP32 per akun.');
        }

        $plain = Device::generatePlainToken();
        $deviceKey = 'esp32-'.strtolower(Str::random(6));

        $device = $request->user()->devices()->create([
            'device_key' => $deviceKey,
            'name' => trim($data['name']),
            'token_hash' => Device::hashToken($plain),
            'token_preview' => Device::previewToken($plain),
        ]);

        return back()
            ->with('success', 'Perangkat "'.$device->name.'" ('.$device->device_key.') ditambahkan.')
            ->with('new_device_token', ['device_key' => $device->device_key, 'token' => $plain]);
    }

    public function rotateToken(Request $request, Device $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);
        $plain = $device->rotateToken();

        return back()
            ->with('success', 'Token baru untuk '.$device->name.' berhasil dibuat. Salin sekarang — hanya ditampilkan sekali.')
            ->with('new_device_token', ['device_key' => $device->device_key, 'token' => $plain]);
    }

    public function destroyDevice(Request $request, Device $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);
        if ($request->user()->devices()->count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 perangkat ESP32 aktif.');
        }

        $name = $device->name;
        $device->delete();

        return back()->with('success', 'Perangkat "'.$name.'" dihapus.');
    }

    private function respond(Request $request, bool $ok, string $message, int $status = 200, array $extra = []): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message] + $extra, $status);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}

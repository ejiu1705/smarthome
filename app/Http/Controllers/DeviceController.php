<?php

namespace App\Http\Controllers;

use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Models\SmartLamp;
use App\Services\CommandDispatchService;
use App\Services\DiagnosticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request, DiagnosticsService $diagnostics): View
    {
        SmartLamp::ensureDefaultsForUser($request->user());
        $lamps = $request->user()->lamps()->orderBy('id')->get();
        $latest = SensorReading::latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at?->greaterThan(now()->subSeconds((int) config('services.device.online_ttl', 90)));
        $openErrors = DeviceLog::whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count();
        $openWarnings = DeviceLog::whereNull('resolved_at')->where('level', 'warning')->count();
        $health = $diagnostics->healthReport($latest, (bool) $online, $openErrors, $openWarnings);
        $brokerStatus = $diagnostics->probeMqttBroker();
        $queuedCount = DeviceCommand::where('device_key', 'esp32-main')->where('status', 'queued')->where('created_at', '>=', now()->subMinutes(10))->count();
        $recentCommands = $request->user()->commands()->latest()->limit(6)->get();
        $transportMode = (string) config('services.device.transport', 'hybrid');
        $deviceToken = (string) config('services.device.token', '');

        return view('pages.devices', compact(
            'lamps',
            'latest',
            'online',
            'health',
            'brokerStatus',
            'queuedCount',
            'recentCommands',
            'transportMode',
            'deviceToken'
        ));
    }

    public function command(Request $request, CommandDispatchService $dispatcher)
    {
        $data = $request->validate([
            'device' => ['required', 'in:door,pump,watering_mode,led,buzzer'],
            'action' => ['required', 'string', 'in:open,close,on,off,auto,manual,toggle,beep'],
            'value' => ['nullable'],
        ]);
        if ($data['device'] === 'door' && !in_array($data['action'], ['open', 'close'], true)) {
            return back()->with('error', 'Perintah pintu tidak valid.');
        }
        if ($data['device'] === 'pump' && !in_array($data['action'], ['on', 'off'], true)) {
            return back()->with('error', 'Perintah pompa tidak valid.');
        }
        if ($data['device'] === 'watering_mode' && !in_array($data['action'], ['auto', 'manual'], true)) {
            return back()->with('error', 'Mode penyiraman tidak valid.');
        }
        if ($data['device'] === 'led' && !in_array($data['action'], ['on', 'off', 'toggle'], true)) {
            return back()->with('error', 'Perintah LED tidak valid.');
        }
        if ($data['device'] === 'buzzer' && !in_array($data['action'], ['on', 'off', 'beep'], true)) {
            return back()->with('error', 'Perintah buzzer tidak valid.');
        }
        if ($data['device'] === 'pump' && $data['action'] === 'on') {
            $latest = SensorReading::latest('recorded_at')->first();
            if (((($latest?->payload ?? [])['soil_sensor'] ?? null) === 'ERROR') || ((($latest?->payload ?? [])['watering_lockout'] ?? false))) {
                return back()->with('error', 'Pompa ditolak: sensor tanah bermasalah atau safety lock aktif.');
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
            is_scalar($data['value'] ?? null) ? (string) $data['value'] : null
        );

        if (!$result['delivered']) {
            return back()->with('error', 'Gagal mengirim perintah via MQTT: '.$result['error']);
        }

        if ($result['transport'] === 'mqtt') {
            return back()->with('success', 'Perintah dikirim langsung ke ESP32 via MQTT. Menunggu ACK & telemetri terbaru.');
        }

        return back()->with('success', 'Perintah masuk antrean kontrol jarak jauh (HTTP ESP32). ESP32 akan langsung mengeksekusinya pada polling berikutnya.');
    }
}

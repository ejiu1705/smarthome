<?php

namespace App\Http\Controllers;

use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Services\CommandDispatchService;
use App\Services\DiagnosticsService;
use App\Services\TelemetryIngestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DebugController extends Controller
{
    public function index(Request $request, DiagnosticsService $diagnostics): View
    {
        $query = DeviceLog::query()->with('resolver');

        $level = $request->string('level')->toString();
        if (in_array($level, ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'], true)) {
            $query->where('level', $level);
        }

        $status = $request->string('status')->toString();
        if ($status === 'open') {
            $query->whereNull('resolved_at');
        } elseif ($status === 'resolved') {
            $query->whereNotNull('resolved_at');
        }

        if ($request->filled('q')) {
            $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $request->string('q')->toString());
            $term = '%'.$escaped.'%';
            $query->where(fn ($q) => $q->where('code', $op, $term)->orWhere('message', $op, $term)->orWhere('module', $op, $term));
        }

        $logs = $query->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')->latest('occurred_at')->paginate(20)->withQueryString();

        $counts = [
            'error' => DeviceLog::whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count(),
            'warning' => DeviceLog::whereNull('resolved_at')->where('level', 'warning')->count(),
            'info' => DeviceLog::whereNull('resolved_at')->whereIn('level', ['info', 'debug'])->count(),
            'resolved' => DeviceLog::whereNotNull('resolved_at')->count(),
        ];

        $latest = SensorReading::latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at && $latest->recorded_at->greaterThan(now()->subSeconds((int) config('services.device.online_ttl', 90)));
        $health = $diagnostics->healthReport($latest, (bool) $online, $counts['error'], $counts['warning']);
        $brokerStatus = $diagnostics->probeMqttBroker();
        $recentRecoveryCommands = DeviceCommand::where('action', 'like', 'system.%')->latest()->limit(5)->get();
        $globalActions = $diagnostics->globalRecoveryActions();
        $mqttConfig = config('services.smarthome_mqtt');

        return view('pages.debug', compact(
            'logs',
            'counts',
            'latest',
            'online',
            'health',
            'brokerStatus',
            'recentRecoveryCommands',
            'globalActions',
            'diagnostics',
            'mqttConfig'
        ));
    }

    public function recover(Request $request, CommandDispatchService $dispatcher): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:ping_status,safe_mode,reset_pump_lock,reset_door_lockout,reinit_sensor,restart'],
            'target' => ['nullable', 'string', 'in:all,dht,soil,ultrasonic,servo,pump,door'],
            'log_id' => ['nullable', 'integer', 'exists:device_logs,id'],
        ]);

        $labels = [
            'ping_status' => 'Ping & Sync Status ESP32',
            'safe_mode' => 'Safe Mode (Semua Aktuator OFF)',
            'reset_pump_lock' => 'Reset Safety Lock Pompa',
            'reset_door_lockout' => 'Reset Lockout Pintu',
            'reinit_sensor' => 'Re-init Sensor ('.strtoupper($data['target'] ?? 'all').')',
            'restart' => 'Restart ESP32',
        ];

        $result = $dispatcher->dispatch(
            $request->user(),
            'system.'.$data['action'],
            [
                'device' => 'system',
                'action' => $data['action'],
                'target' => $data['target'] ?? null,
                'log_id' => isset($data['log_id']) ? (int) $data['log_id'] : null,
                'source' => 'web-debug',
            ],
            $data['target'] ?? null
        );

        if (!$result['delivered']) {
            $cfg = config('services.smarthome_mqtt');

            return back()->with('error', 'Gagal mengirim perintah "'.$labels[$data['action']].'" ke broker MQTT ('.$cfg['host'].':'.$cfg['port'].'). Pastikan Mosquitto dan listener MQTT sedang aktif.');
        }

        if ($result['transport'] === 'mqtt') {
            return back()->with('success', 'Perintah pemulihan "'.$labels[$data['action']].'" berhasil dikirim ke ESP32 via MQTT. Pantau status ACK dan telemetri terbaru.');
        }

        return back()->with('success', 'Perintah pemulihan "'.$labels[$data['action']].'" masuk antrean jarak jauh (HTTP ESP32). ESP32 akan mengeksekusinya saat polling berikutnya.');
    }

    public function simulate(Request $request, TelemetryIngestionService $ingestion): RedirectResponse
    {
        $data = $request->validate([
            'scenario' => ['required', 'string', 'in:normal_telemetry,soil_error,pump_timeout,dht_error,door_lockout'],
        ]);

        $message = $ingestion->simulateScenario($data['scenario']);

        return back()->with('success', $message);
    }

    public function export(Request $request, DiagnosticsService $diagnostics): Response
    {
        $latest = SensorReading::latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at && $latest->recorded_at->greaterThan(now()->subSeconds((int) config('services.device.online_ttl', 90)));
        $openErrors = DeviceLog::whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count();
        $openWarnings = DeviceLog::whereNull('resolved_at')->where('level', 'warning')->count();

        $report = [
            'exported_at' => now()->toIso8601String(),
            'app' => config('app.name'),
            'esp32_online' => (bool) $online,
            'transport_mode' => config('services.device.transport', 'hybrid'),
            'health' => $diagnostics->healthReport($latest, (bool) $online, $openErrors, $openWarnings),
            'mqtt_broker' => $diagnostics->probeMqttBroker(),
            'latest_telemetry' => $latest,
            'automation_rules' => $request->user()->automationRules()->orderBy('id')->get(),
            'recent_logs' => DeviceLog::latest('occurred_at')->limit(50)->get(),
            'recent_commands' => $request->user()->commands()->latest()->limit(30)->get(),
        ];

        $filename = 'smarthome-diagnostics-'.now()->format('Ymd-His').'.json';

        return response(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function resolve(Request $request, DeviceLog $log): RedirectResponse
    {
        $data = $request->validate([
            'reopen' => ['nullable', 'boolean'],
            'resolution_note' => ['nullable', 'string', 'max:255'],
        ]);

        if (!empty($data['reopen'])) {
            $log->update([
                'resolved_at' => null,
                'resolved_by' => null,
                'resolution_note' => null,
            ]);

            return back()->with('success', 'Log '.$log->code.' dibuka kembali sebagai aktif.');
        }

        $log->update([
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
            'resolution_note' => trim((string) ($data['resolution_note'] ?? '')) ?: 'Ditandai selesai dari halaman Debug',
        ]);

        return back()->with('success', 'Log '.$log->code.' ditandai selesai.');
    }

    public function clearResolved(): RedirectResponse
    {
        $deleted = DeviceLog::whereNotNull('resolved_at')->delete();

        if ($deleted === 0) {
            return back()->with('warning', 'Tidak ada log selesai untuk dibersihkan.');
        }

        return back()->with('success', $deleted.' log yang sudah selesai berhasil dibersihkan.');
    }
}

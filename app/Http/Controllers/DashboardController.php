<?php

namespace App\Http\Controllers;

use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Models\SmartLamp;
use App\Services\DiagnosticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DiagnosticsService $diagnostics): View
    {
        $user = $request->user();
        $primaryDevice = $user->primaryDevice();
        $deviceKeys = $user->ownedDeviceKeys();

        SmartLamp::ensureDefaultsForUser($user);
        $lamps = $user->lamps()->orderBy('id')->get();
        $lampsOnCount = $lamps->where('is_on', true)->count();
        $lampsTotal = $lamps->count();

        $ttl = (int) config('services.device.online_ttl', 90);
        $latest = SensorReading::whereIn('device_key', $deviceKeys)->latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at && $latest->recorded_at->greaterThan(now()->subSeconds($ttl));
        $readings = SensorReading::whereIn('device_key', $deviceKeys)->where('recorded_at', '>=', now()->subHours(12))->orderBy('recorded_at')->get();
        $trend = $readings->map(fn ($item) => ['time' => $item->recorded_at?->format('H:i'), 'temperature' => $item->temperature_c, 'soil' => $item->soil_percent])->values();
        $recentLogs = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->latest('occurred_at')->limit(4)->get();
        $openErrorCount = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count();
        $openWarningCount = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->where('level', 'warning')->count();
        $health = $diagnostics->healthReport($latest, (bool) $online, $openErrorCount, $openWarningCount);
        $commandCount = DeviceCommand::whereIn('device_key', $deviceKeys)->where('created_at', '>=', now()->startOfDay())->count();

        return view('pages.dashboard', compact(
            'primaryDevice',
            'latest',
            'online',
            'readings',
            'trend',
            'recentLogs',
            'commandCount',
            'health',
            'openErrorCount',
            'lamps',
            'lampsOnCount',
            'lampsTotal'
        ));
    }

    public function data(Request $request, DiagnosticsService $diagnostics): JsonResponse
    {
        $user = $request->user();
        $deviceKeys = $user->ownedDeviceKeys();

        $ttl = (int) config('services.device.online_ttl', 90);
        $latest = SensorReading::whereIn('device_key', $deviceKeys)->latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at && $latest->recorded_at->greaterThan(now()->subSeconds($ttl));
        $readings = SensorReading::whereIn('device_key', $deviceKeys)->where('recorded_at', '>=', now()->subHours(12))->orderBy('recorded_at')->get();
        $trend = $readings->map(fn ($item) => ['time' => $item->recorded_at?->format('H:i'), 'temperature' => $item->temperature_c, 'soil' => $item->soil_percent])->values();
        $openErrorCount = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count();
        $openWarningCount = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->where('level', 'warning')->count();
        $health = $diagnostics->healthReport($latest, (bool) $online, $openErrorCount, $openWarningCount);
        $lamps = $user->lamps()->orderBy('id')->get(['id', 'lamp_key', 'is_on']);

        return response()->json([
            'online' => (bool) $online,
            'last_seen' => $latest?->recorded_at?->toIso8601String(),
            'reading' => $latest,
            'health' => $health,
            'open_error_count' => $openErrorCount,
            'lamps_on_count' => $lamps->where('is_on', true)->count(),
            'lamps_total' => $lamps->count(),
            'lamps' => $lamps->map(fn ($l) => ['id' => $l->id, 'lamp_key' => $l->lamp_key, 'is_on' => (bool) $l->is_on])->values(),
            'trend' => $trend,
            'recent_errors' => DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->latest('occurred_at')->limit(3)->get(),
        ]);
    }
}

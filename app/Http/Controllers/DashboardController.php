<?php

namespace App\Http\Controllers;

use App\Models\Device;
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
        $lampsOnCount = $lamps->where('is_on', true)->count();
        $lampsTotal = $lamps->count();

        $ttl = (int) config('services.device.online_ttl', 90);
        $readings = SensorReading::whereIn('device_key', $deviceKeys)
            ->where('recorded_at', '>=', now()->subHours(12))
            ->orderBy('recorded_at')
            ->get();
        $displayTz = (string) config('app.display_timezone', 'Asia/Jakarta');
        $latest = $readings->last() ?: SensorReading::whereIn('device_key', $deviceKeys)->latest('recorded_at')->first();
        $online = SensorReading::isDeviceOnline($latest, $ttl);
        $trend = $readings->map(fn ($item) => ['time' => $item->recorded_at?->copy()->timezone($displayTz)->format('H:i'), 'temperature' => $item->temperature_c, 'soil' => $item->soil_percent])->values();

        $recentLogs = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->latest('occurred_at')->limit(4)->get();
        $logAgg = DeviceLog::whereIn('device_key', $deviceKeys)
            ->whereNull('resolved_at')
            ->selectRaw("SUM(CASE WHEN level IN ('error','critical','alert','emergency') THEN 1 ELSE 0 END) as err_cnt, SUM(CASE WHEN level = 'warning' THEN 1 ELSE 0 END) as warn_cnt")
            ->first();
        $openErrorCount = (int) ($logAgg->err_cnt ?? 0);
        $openWarningCount = (int) ($logAgg->warn_cnt ?? 0);
        $health = $diagnostics->healthReport($latest, (bool) $online, $openErrorCount, $openWarningCount);

        return view('pages.dashboard', compact(
            'primaryDevice',
            'latest',
            'online',
            'readings',
            'trend',
            'recentLogs',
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
        $readings = SensorReading::whereIn('device_key', $deviceKeys)
            ->where('recorded_at', '>=', now()->subHours(12))
            ->orderBy('recorded_at')
            ->get();
        $displayTz = (string) config('app.display_timezone', 'Asia/Jakarta');
        $latest = $readings->last() ?: SensorReading::whereIn('device_key', $deviceKeys)->latest('recorded_at')->first();
        $online = SensorReading::isDeviceOnline($latest, $ttl);
        $trend = $readings->map(fn ($item) => ['time' => $item->recorded_at?->copy()->timezone($displayTz)->format('H:i'), 'temperature' => $item->temperature_c, 'soil' => $item->soil_percent])->values();

        $logAgg = DeviceLog::whereIn('device_key', $deviceKeys)
            ->whereNull('resolved_at')
            ->selectRaw("SUM(CASE WHEN level IN ('error','critical','alert','emergency') THEN 1 ELSE 0 END) as err_cnt, SUM(CASE WHEN level = 'warning' THEN 1 ELSE 0 END) as warn_cnt")
            ->first();
        $openErrorCount = (int) ($logAgg->err_cnt ?? 0);
        $openWarningCount = (int) ($logAgg->warn_cnt ?? 0);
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
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Services\DiagnosticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DiagnosticsService $diagnostics): View
    {
        $latest = SensorReading::latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at && $latest->recorded_at->greaterThan(now()->subSeconds((int) env('DEVICE_ONLINE_TTL', 90)));
        $readings = SensorReading::where('recorded_at', '>=', now()->subHours(12))->orderBy('recorded_at')->get();
        $trend = $readings->map(fn ($item) => ['time' => $item->recorded_at?->format('H:i'), 'temperature' => $item->temperature_c, 'soil' => $item->soil_percent])->values();
        $recentLogs = DeviceLog::whereNull('resolved_at')->latest('occurred_at')->limit(4)->get();
        $openErrorCount = DeviceLog::whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count();
        $openWarningCount = DeviceLog::whereNull('resolved_at')->where('level', 'warning')->count();
        $health = $diagnostics->healthReport($latest, (bool) $online, $openErrorCount, $openWarningCount);
        $commandCount = DeviceCommand::where('created_at', '>=', now()->startOfDay())->count();

        return view('pages.dashboard', compact('latest', 'online', 'readings', 'trend', 'recentLogs', 'commandCount', 'health', 'openErrorCount'));
    }

    public function data(DiagnosticsService $diagnostics): JsonResponse
    {
        $latest = SensorReading::latest('recorded_at')->first();
        $online = $latest && $latest->recorded_at && $latest->recorded_at->greaterThan(now()->subSeconds((int) env('DEVICE_ONLINE_TTL', 90)));
        $readings = SensorReading::where('recorded_at', '>=', now()->subHours(12))->orderBy('recorded_at')->get();
        $trend = $readings->map(fn ($item) => ['time' => $item->recorded_at?->format('H:i'), 'temperature' => $item->temperature_c, 'soil' => $item->soil_percent])->values();
        $openErrorCount = DeviceLog::whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count();
        $openWarningCount = DeviceLog::whereNull('resolved_at')->where('level', 'warning')->count();
        $health = $diagnostics->healthReport($latest, (bool) $online, $openErrorCount, $openWarningCount);

        return response()->json([
            'online' => (bool) $online,
            'last_seen' => $latest?->recorded_at?->toIso8601String(),
            'reading' => $latest,
            'health' => $health,
            'open_error_count' => $openErrorCount,
            'trend' => $trend,
            'recent_errors' => DeviceLog::whereNull('resolved_at')->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->latest('occurred_at')->limit(3)->get(),
        ]);
    }
}

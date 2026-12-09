<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyDeviceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $provided = trim((string) $request->header('X-Device-Token', ''));
        if ($provided === '') {
            return response()->json(['message' => 'Unauthorized device'], 401);
        }

        // 1. Per-device isolated token lookup (preferred)
        $device = Device::findByPlainToken($provided);
        if ($device) {
            $request->attributes->set('authenticated_device', $device);
            if (!$device->last_seen_at || $device->last_seen_at->lt(now()->subSeconds(30))) {
                $device->forceFill(['last_seen_at' => now()])->saveQuietly();
            }

            return $next($request);
        }

        // 2. Legacy global IOT_DEVICE_TOKEN fallback for seamless backwards compatibility
        $expected = (string) config('services.device.token', '');
        if ($expected !== '' && hash_equals($expected, $provided)) {
            $fallbackDevice = Device::where('device_key', (string) ($request->input('device_id') ?: $request->query('device_id', 'esp32-main')))->first();
            if ($fallbackDevice) {
                $request->attributes->set('authenticated_device', $fallbackDevice);
            }

            return $next($request);
        }

        return response()->json(['message' => 'Unauthorized device'], 401);
    }
}

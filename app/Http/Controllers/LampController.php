<?php

namespace App\Http\Controllers;

use App\Models\SmartLamp;
use App\Services\CommandDispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LampController extends Controller
{
    /**
     * Toggle a single manual lamp ON or OFF (no sensor dependency). Supports instant AJAX JSON.
     */
    public function toggle(Request $request, SmartLamp $lamp, CommandDispatchService $dispatcher): RedirectResponse|JsonResponse
    {
        abort_unless($lamp->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'state' => ['nullable', 'in:on,off,toggle'],
        ]);

        $requested = $data['state'] ?? 'toggle';
        $nextState = match ($requested) {
            'on' => true,
            'off' => false,
            default => !$lamp->is_on,
        };
        $action = $nextState ? 'on' : 'off';

        $lamp->update([
            'is_on' => $nextState,
            'last_toggled_at' => now(),
        ]);

        $deviceKey = $request->user()->primaryDevice()->device_key;
        $result = $dispatcher->dispatch(
            $request->user(),
            'lamp.'.$lamp->lamp_key.'.'.$action,
            [
                'device' => 'lamp',
                'action' => $action,
                'target' => $lamp->lamp_key,
                'pin' => $lamp->gpio_pin,
                'value' => $nextState ? '1' : '0',
                'source' => 'web-lamp',
            ],
            'GPIO '.$lamp->gpio_pin,
            $deviceKey
        );

        $message = $result['delivered']
            ? $lamp->name.' (GPIO '.$lamp->gpio_pin.') '.($nextState ? 'dinyalakan' : 'dimatikan').'.'
            : $lamp->name.' diubah ke '.($nextState ? 'ON' : 'OFF').' di web, tetapi gagal dikirim via MQTT.';

        if ($request->expectsJson()) {
            $all = $request->user()->lamps()->get(['lamp_key', 'is_on']);

            return response()->json([
                'ok' => (bool) $result['delivered'],
                'warning' => !$result['delivered'],
                'message' => $message,
                'lamp' => [
                    'id' => $lamp->id,
                    'lamp_key' => $lamp->lamp_key,
                    'is_on' => (bool) $lamp->is_on,
                ],
                'lamps_on_count' => $all->where('is_on', true)->count(),
                'lamps_total' => $all->count(),
            ]);
        }

        return back()->with($result['delivered'] ? 'success' : 'warning', $message);
    }

    /**
     * Master switch: turn all manual lamps ON or OFF at once. Supports instant AJAX JSON.
     */
    public function toggleAll(Request $request, CommandDispatchService $dispatcher): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'state' => ['required', 'in:on,off'],
        ]);

        $nextState = $data['state'] === 'on';
        $lamps = $request->user()->lamps()->orderBy('id')->get();

        if ($lamps->isEmpty()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Belum ada lampu yang terdaftar.'], 422);
            }

            return back()->with('warning', 'Belum ada lampu yang terdaftar.');
        }

        $request->user()->lamps()->update([
            'is_on' => $nextState,
            'last_toggled_at' => now(),
        ]);

        $pins = $lamps->pluck('gpio_pin')->values()->all();
        $deviceKey = $request->user()->primaryDevice()->device_key;
        $result = $dispatcher->dispatch(
            $request->user(),
            'lamp.all.'.$data['state'],
            [
                'device' => 'lamp',
                'action' => $nextState ? 'all_on' : 'all_off',
                'target' => 'all',
                'pins' => $pins,
                'value' => $nextState ? '1' : '0',
                'source' => 'web-lamp-master',
            ],
            count($pins).' lampu',
            $deviceKey
        );

        $message = $result['delivered']
            ? 'Semua lampu ('.count($pins).') '.($nextState ? 'dinyalakan' : 'dimatikan').'.'
            : 'Status semua lampu diubah, tetapi gagal dikirim via MQTT.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => (bool) $result['delivered'],
                'warning' => !$result['delivered'],
                'message' => $message,
                'all_state' => $nextState,
                'lamps_on_count' => $nextState ? count($pins) : 0,
                'lamps_total' => count($pins),
            ]);
        }

        return back()->with($result['delivered'] ? 'success' : 'warning', $message);
    }

    /**
     * Add a new manual lamp channel mapped to a safe ESP32 output GPIO pin.
     */
    public function store(Request $request): RedirectResponse
    {
        $safePins = [2, 4, 5, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 23, 25, 26, 27, 32, 33];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'room' => ['required', 'string', 'max:60'],
            'gpio_pin' => [
                'required',
                'integer',
                Rule::in($safePins),
                Rule::unique('smart_lamps', 'gpio_pin')->where('user_id', $request->user()->id),
            ],
        ], [
            'gpio_pin.in' => 'Pilih pin GPIO output ESP32 yang aman (hindari pin flash 6–11 dan input-only 34–39).',
            'gpio_pin.unique' => 'Pin GPIO tersebut sudah digunakan oleh lampu lain. Pilih pin GPIO yang berbeda.',
        ]);

        $slug = Str::slug($data['name'], '_');
        $lampKey = Str::limit($slug ?: 'lamp', 48, '').'_'.substr(bin2hex(random_bytes(3)), 0, 6);

        $request->user()->lamps()->create([
            'lamp_key' => $lampKey,
            'name' => trim($data['name']),
            'room' => trim($data['room']),
            'gpio_pin' => (int) $data['gpio_pin'],
            'is_on' => false,
        ]);

        return back()->with('success', 'Lampu "'.$data['name'].'" (GPIO '.$data['gpio_pin'].') berhasil ditambahkan.');
    }

    /**
     * Remove a manual lamp channel.
     */
    public function destroy(Request $request, SmartLamp $lamp): RedirectResponse
    {
        abort_unless($lamp->user_id === $request->user()->id, 404);
        $name = $lamp->name;
        $lamp->delete();

        return back()->with('success', 'Lampu "'.$name.'" dihapus.');
    }
}

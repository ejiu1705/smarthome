<?php

namespace App\Http\Controllers;

use App\Models\DeviceSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'target_type' => ['required', 'in:lamp,lamp_all,pump,door'],
            'smart_lamp_id' => ['nullable', 'integer'],
            'action' => ['required', 'in:on,off,open,close'],
            'run_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
        ], [
            'run_time.regex' => 'Format jam harus HH:MM (contoh 18:00).',
        ]);

        $user = $request->user();
        if ($user->schedules()->count() >= 20) {
            return back()->with('error', 'Maksimal 20 jadwal otomatis per akun.');
        }

        $lampId = null;
        if ($data['target_type'] === 'lamp') {
            $lamp = $user->lamps()->whereKey($data['smart_lamp_id'] ?? 0)->first();
            if (!$lamp) {
                return back()->withErrors(['smart_lamp_id' => 'Pilih lampu yang valid.'])->withInput();
            }
            $lampId = $lamp->id;
        }

        if ($data['target_type'] === 'door' && !in_array($data['action'], ['open', 'close'], true)) {
            return back()->withErrors(['action' => 'Aksi pintu hanya bisa buka (open) atau kunci (close).'])->withInput();
        }
        if ($data['target_type'] !== 'door' && !in_array($data['action'], ['on', 'off'], true)) {
            return back()->withErrors(['action' => 'Aksi lampu/pompa hanya bisa nyala (on) atau mati (off).'])->withInput();
        }

        $days = !empty($data['days_of_week'])
            ? array_values(array_unique(array_map('intval', $data['days_of_week'])))
            : [1, 2, 3, 4, 5, 6, 7];

        $user->schedules()->create([
            'device_key' => $user->primaryDevice()->device_key,
            'name' => trim($data['name']),
            'target_type' => $data['target_type'],
            'smart_lamp_id' => $lampId,
            'action' => $data['action'],
            'run_time' => $data['run_time'],
            'days_of_week' => $days,
            'enabled' => true,
        ]);

        return back()->with('success', 'Jadwal "'.$data['name'].'" ('.$data['run_time'].') berhasil ditambahkan.');
    }

    public function toggle(Request $request, DeviceSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->user_id === $request->user()->id, 404);
        $schedule->update(['enabled' => !$schedule->enabled]);

        return back()->with('success', 'Jadwal "'.$schedule->name.'" '.($schedule->enabled ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(Request $request, DeviceSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->user_id === $request->user()->id, 404);
        $name = $schedule->name;
        $schedule->delete();

        return back()->with('success', 'Jadwal "'.$name.'" dihapus.');
    }
}

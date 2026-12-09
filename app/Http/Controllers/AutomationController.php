<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\SmartLamp;
use App\Services\CommandDispatchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $rules = $user->automationRules()->orderBy('id')->get();
        if ($rules->isEmpty()) {
            AutomationRule::ensureDefaultsForUser($user);
            $rules = $user->automationRules()->orderBy('id')->get();
        }
        $lamps = $user->lamps()->orderBy('id')->get();
        if ($lamps->isEmpty()) {
            SmartLamp::ensureDefaultsForUser($user);
            $lamps = $user->lamps()->orderBy('id')->get();
        }
        $schedules = $user->schedules()->with('lamp')->orderBy('run_time')->get();

        return view('pages.automation', compact('rules', 'schedules', 'lamps'));
    }

    public function update(Request $request, AutomationRule $rule, CommandDispatchService $dispatcher)
    {
        abort_unless($rule->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'threshold' => ['nullable', 'integer', 'between:5,80'],
            'close_after_seconds' => ['nullable', 'integer', 'between:3,120'],
            'max_runtime_seconds' => ['nullable', 'integer', 'between:5,300'],
        ]);

        $config = $rule->config ?? [];
        if (isset($data['threshold'])) {
            $config['soil_threshold'] = (int) $data['threshold'];
        }
        if (isset($data['close_after_seconds'])) {
            $config['close_after_seconds'] = (int) $data['close_after_seconds'];
        }
        if (isset($data['max_runtime_seconds'])) {
            $config['max_runtime_seconds'] = (int) $data['max_runtime_seconds'];
        }

        $rule->update(['enabled' => (bool) $data['enabled'], 'config' => $config]);

        $deviceKey = $request->user()->primaryDevice()->device_key;
        $result = $dispatcher->dispatch(
            $request->user(),
            'automation.'.$rule->rule_key,
            [
                'device' => 'automation',
                'action' => 'configure',
                'rule' => $rule->rule_key,
                'enabled' => (bool) $data['enabled'],
                'config' => $config,
                'source' => 'web-automation',
            ],
            $data['enabled'] ? 'enabled' : 'disabled',
            $deviceKey
        );

        if (!$result['delivered']) {
            return back()->with('warning', 'Pengaturan tersimpan di server, tetapi gagal dikirim ke ESP32 karena broker MQTT belum tersambung.');
        }

        if ($result['transport'] === 'mqtt') {
            return back()->with('success', 'Pengaturan otomasi "'.$rule->name.'" diperbarui dan dikirim ke ESP32 via MQTT.');
        }

        return back()->with('success', 'Pengaturan otomasi "'.$rule->name.'" tersimpan dan masuk antrean sinkronisasi jarak jauh (HTTP ESP32).');
    }
}

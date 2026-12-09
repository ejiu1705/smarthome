<?php

namespace App\Http\Controllers;

use App\Models\DeviceCommand;
use App\Services\CommandDispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $query = $request->user()->commands()->latest();
        if (in_array($status, ['queued', 'published', 'acknowledged', 'failed'], true)) {
            $query->where('status', $status);
        }

        $commands = $query->paginate(25)->withQueryString();
        $grouped = $request->user()->commands()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $counts = [
            'all' => (int) $grouped->sum(),
            'acknowledged' => (int) ($grouped['acknowledged'] ?? 0),
            'published' => (int) ($grouped['published'] ?? 0),
            'queued' => (int) ($grouped['queued'] ?? 0),
            'failed' => (int) ($grouped['failed'] ?? 0),
        ];

        return view('pages.activity', compact('commands', 'counts', 'status'));
    }

    public function retry(Request $request, DeviceCommand $command, CommandDispatchService $dispatcher): RedirectResponse
    {
        abort_unless($command->user_id === $request->user()->id, 404);

        $payload = is_array($command->payload) ? $command->payload : [];
        unset($payload['request_id'], $payload['issued_at']);
        $payload['retried_from'] = $command->request_id;

        $result = $dispatcher->dispatch(
            $request->user(),
            $command->action,
            $payload,
            $command->value,
            $command->device_key
        );

        if (!$result['delivered']) {
            return back()->with('error', 'Gagal mengirim ulang perintah: broker MQTT tidak terjangkau.');
        }

        if ($result['transport'] === 'mqtt') {
            return back()->with('success', 'Perintah "'.$command->action.'" berhasil dikirim ulang ke ESP32 via MQTT.');
        }

        return back()->with('success', 'Perintah "'.$command->action.'" masuk antrean kontrol jarak jauh (HTTP ESP32).');
    }
}

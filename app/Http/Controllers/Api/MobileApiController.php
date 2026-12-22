<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AutomationRule;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Models\SmartLamp;
use App\Models\User;
use App\Services\AlertNotificationService;
use App\Services\CommandDispatchService;
use App\Services\DiagnosticsService;
use App\Services\TelemetryIngestionService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Token-authenticated JSON API for the native Android client.
 * Reuses the existing models and command dispatcher; it does not create a
 * second IoT command pipeline or a second database.
 */
class MobileApiController extends Controller
{
    private function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'message' => $message, 'data' => $data], $status);
    }

    private function failure(string $message, int $status = 422, array $errors = []): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message, 'errors' => $errors, 'data' => null], $status);
    }

    private function publicUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatarUrl(),
            'telegram_chat_id' => $user->telegram_chat_id,
            'alert_on_error' => (bool) $user->alert_on_error,
            'alert_on_offline' => (bool) $user->alert_on_offline,
        ];
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return $this->failure('Email atau password tidak sesuai.', 422);
        }

        // Existing web accounts may not have an ESP32 device provisioned yet.
        // Return a device secret only when a new default device is created.
        $deviceInfo = Device::ensureDefaultForUser($user);

        $token = $user->createToken('smarthome-android')->plainTextToken;
        $response = ['token' => $token, 'user' => $this->publicUser($user)];
        if (!empty($deviceInfo['plain_token'])) {
            $response['device_key'] = $deviceInfo['device']->device_key;
            $response['device_token'] = $deviceInfo['plain_token'];
        }

        return $this->success($response, 'Login berhasil.');
    }

    public function register(Request $request): JsonResponse
    {
        abort_unless(config('services.device.allow_registration', true), 403, 'Pendaftaran akun baru sedang dinonaktifkan oleh pemilik rumah.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);

        // Return the ESP32 token only at creation time so firmware can be provisioned.
        $deviceInfo = Device::ensureDefaultForUser($user);
        SmartLamp::ensureDefaultsForUser($user);
        AutomationRule::ensureDefaultsForUser($user);

        $token = $user->createToken('smarthome-android')->plainTextToken;
        return $this->success([
            'token' => $token,
            'user' => $this->publicUser($user),
            'device_key' => $deviceInfo['device']->device_key,
            'device_token' => $deviceInfo['plain_token'],
        ], 'Akun berhasil dibuat.', 201);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $status = Password::sendResetLink(['email' => strtolower(trim($data['email']))]);
        if ($status === Password::RESET_THROTTLED) {
            return $this->failure('Terlalu banyak permintaan reset password. Coba kembali beberapa saat lagi.', 429);
        }

        return $this->success(['accepted' => true], 'Jika email terdaftar, instruksi reset password akan dikirim.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'password_confirmation' => ['required', 'string'],
        ]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });
        if ($status === Password::PASSWORD_RESET) {
            return $this->success(['status' => $status], 'Password berhasil diperbarui.');
        }
        return $this->failure(__($status), 422);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return $this->success(['logged_out' => true], 'Logout berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($this->publicUser($request->user()));
    }

    public function devices(Request $request): JsonResponse
    {
        $user = $request->user();
        $provision = null;
        if (!$user->devices()->exists()) {
            $created = Device::ensureDefaultForUser($user);
            if (!empty($created['plain_token'])) {
                $provision = [
                    'device_key' => $created['device']->device_key,
                    'device_token' => $created['plain_token'],
                    'name' => $created['device']->name,
                ];
            }
        }

        return $this->success([
            'devices' => $user->devices()->orderBy('id')->get(['id', 'device_key', 'name', 'token_preview', 'last_seen_at']),
            'provision' => $provision,
            'limit' => 5,
        ]);
    }

    public function addDevice(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $user = $request->user();
        if ($user->devices()->count() >= 5) {
            return $this->failure('Maksimal 5 perangkat ESP32 per akun.');
        }

        $plain = Device::generatePlainToken();
        $deviceKey = 'esp32-'.strtolower(Str::random(6));
        $device = $user->devices()->create([
            'device_key' => $deviceKey,
            'name' => trim($data['name']),
            'token_hash' => Device::hashToken($plain),
            'token_preview' => Device::previewToken($plain),
        ]);

        return $this->success([
            'device' => $device->only(['id', 'device_key', 'name', 'token_preview', 'last_seen_at']),
            'device_key' => $device->device_key,
            'device_token' => $plain,
        ], 'Perangkat berhasil ditambahkan. Simpan token sekarang; token tidak ditampilkan lagi.', 201);
    }

    public function rotateDeviceToken(Request $request, Device $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);
        $plain = $device->rotateToken();
        return $this->success([
            'device' => $device->fresh()->only(['id', 'device_key', 'name', 'token_preview', 'last_seen_at']),
            'device_key' => $device->device_key,
            'device_token' => $plain,
        ], 'Token perangkat diperbarui. Simpan token baru sekarang; token hanya ditampilkan sekali.');
    }

    public function deleteDevice(Request $request, Device $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);
        if ($request->user()->devices()->count() <= 1) {
            return $this->failure('Minimal harus ada 1 perangkat ESP32 aktif.');
        }
        $name = $device->name;
        $deviceKey = $device->device_key;
        DB::transaction(function () use ($request, $device, $deviceKey): void {
            SensorReading::where('device_key', $deviceKey)->delete();
            DeviceLog::where('device_key', $deviceKey)->delete();
            DeviceCommand::where('user_id', $request->user()->id)->where('device_key', $deviceKey)->delete();
            $request->user()->schedules()->where('device_key', $deviceKey)->delete();
            $device->delete();
        });
        return $this->success(['deleted' => true], 'Perangkat "'.$name.'" dan riwayat khusus perangkatnya berhasil dihapus.');
    }

    public function testTelegram(Request $request, AlertNotificationService $alerts): JsonResponse
    {
        $data = $request->validate([
            'chat_id' => ['nullable', 'string', 'max:64', 'regex:/^-?\\d+$/'],
        ]);
        if (array_key_exists('chat_id', $data)) {
            $request->user()->update(['telegram_chat_id' => trim((string) $data['chat_id'])]);
        }
        $result = $alerts->sendTest($request->user()->fresh());
        return $result['ok']
            ? $this->success(['sent' => true], $result['message'])
            : $this->failure($result['message'], 422);
    }

    public function dashboard(Request $request, DiagnosticsService $diagnostics): JsonResponse
    {
        $user = $request->user();
        $deviceKeys = $user->ownedDeviceKeys();
        $ttl = (int) config('services.device.online_ttl', 90);
        $readings = SensorReading::whereIn('device_key', $deviceKeys)
            ->where('recorded_at', '>=', now()->subHours(12))
            ->orderBy('recorded_at')->get();
        $latest = $readings->last() ?: SensorReading::whereIn('device_key', $deviceKeys)->latest('recorded_at')->first();
        $online = SensorReading::isDeviceOnline($latest, $ttl);
        $lamps = $user->lamps()->orderBy('id')->get(['id', 'lamp_key', 'name', 'room', 'gpio_pin', 'is_on']);
        if ($lamps->isEmpty()) {
            SmartLamp::ensureDefaultsForUser($user);
            $lamps = $user->lamps()->orderBy('id')->get(['id', 'lamp_key', 'name', 'room', 'gpio_pin', 'is_on']);
        }
        $agg = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')
            ->selectRaw("SUM(CASE WHEN level IN ('error','critical','alert','emergency') THEN 1 ELSE 0 END) AS err_cnt, SUM(CASE WHEN level = 'warning' THEN 1 ELSE 0 END) AS warn_cnt")
            ->first();
        $errors = (int) ($agg->err_cnt ?? 0);
        $warnings = (int) ($agg->warn_cnt ?? 0);
        $timezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $trend = $readings->map(fn ($item) => [
            'time' => $item->recorded_at?->copy()->timezone($timezone)->format('H:i'),
            'temperature' => $item->temperature_c,
            'soil' => $item->soil_percent,
        ])->values();

        return $this->success([
            'online' => (bool) $online,
            'last_seen' => $latest?->recorded_at?->toIso8601String(),
            'reading' => $latest,
            'health' => $diagnostics->healthReport($latest, (bool) $online, $errors, $warnings),
            'open_error_count' => $errors,
            'open_warning_count' => $warnings,
            'lamps_on_count' => $lamps->where('is_on', true)->count(),
            'lamps_total' => $lamps->count(),
            'lamps' => $lamps->values(),
            'trend' => $trend,
            'recent_logs' => DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')->latest('occurred_at')->limit(4)->get(),
        ]);
    }

    public function lamps(Request $request): JsonResponse
    {
        $user = $request->user();
        SmartLamp::ensureDefaultsForUser($user);
        return $this->success($user->lamps()->orderBy('id')->get(['id', 'lamp_key', 'name', 'room', 'gpio_pin', 'is_on']));
    }

    public function addLamp(Request $request): JsonResponse
    {
        $safePins = [2, 4, 5, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 23, 25, 26, 27, 32, 33];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'room' => ['required', 'string', 'max:60'],
            'gpio_pin' => ['required', 'integer', Rule::in($safePins), Rule::unique('smart_lamps', 'gpio_pin')->where('user_id', $request->user()->id)],
        ]);
        $slug = Str::slug($data['name'], '_');
        $lamp = $request->user()->lamps()->create([
            'lamp_key' => Str::limit($slug ?: 'lamp', 48, '').'_'.Str::lower(Str::random(6)),
            'name' => trim($data['name']),
            'room' => trim($data['room']),
            'gpio_pin' => (int) $data['gpio_pin'],
            'is_on' => false,
        ]);
        return $this->success($lamp, 'Lampu berhasil ditambahkan.', 201);
    }

    public function deleteLamp(Request $request, SmartLamp $lamp): JsonResponse
    {
        abort_unless($lamp->user_id === $request->user()->id, 404);
        $lamp->delete();
        return $this->success(['deleted' => true], 'Lampu berhasil dihapus.');
    }

    public function toggleLamp(Request $request, SmartLamp $lamp, CommandDispatchService $dispatcher): JsonResponse
    {
        abort_unless($lamp->user_id === $request->user()->id, 404);
        $data = $request->validate(['state' => ['required', 'in:on,off,toggle']]);
        $next = match ($data['state']) { 'on' => true, 'off' => false, default => !$lamp->is_on };
        $lamp->update(['is_on' => $next, 'last_toggled_at' => now()]);
        $result = $dispatcher->dispatch(
            $request->user(), 'lamp.'.$lamp->lamp_key.($next ? '.on' : '.off'),
            ['device' => 'lamp', 'action' => $next ? 'on' : 'off', 'target' => $lamp->lamp_key, 'pin' => $lamp->gpio_pin, 'value' => $next ? '1' : '0', 'source' => 'android-native'],
            'GPIO '.$lamp->gpio_pin, $request->user()->primaryDevice()->device_key
        );
        return $this->success([
            'ok' => (bool) $result['delivered'],
            'lamp' => $lamp->fresh(),
            'transport' => $result['transport'],
            'warning' => !$result['delivered'],
        ], $result['delivered'] ? 'Perintah lampu dikirim.' : 'Status berubah, tetapi pengiriman perintah gagal.', $result['delivered'] ? 200 : 503);
    }

    public function toggleAllLamps(Request $request, CommandDispatchService $dispatcher): JsonResponse
    {
        $data = $request->validate(['state' => ['required', 'in:on,off']]);
        $lamps = $request->user()->lamps()->orderBy('id')->get();
        if ($lamps->isEmpty()) return $this->failure('Belum ada lampu yang terdaftar.');
        $on = $data['state'] === 'on';
        $request->user()->lamps()->update(['is_on' => $on, 'last_toggled_at' => now()]);
        $pins = $lamps->pluck('gpio_pin')->values()->all();
        $result = $dispatcher->dispatch(
            $request->user(), 'lamp.all.'.$data['state'],
            ['device' => 'lamp', 'action' => $on ? 'all_on' : 'all_off', 'target' => 'all', 'pins' => $pins, 'value' => $on ? '1' : '0', 'source' => 'android-native'],
            count($pins).' lampu', $request->user()->primaryDevice()->device_key
        );
        return $this->success(['ok' => (bool) $result['delivered'], 'all_state' => $on, 'lamps_on_count' => $on ? count($pins) : 0, 'lamps_total' => count($pins)], 'Perintah massal diproses.', $result['delivered'] ? 200 : 503);
    }

    public function command(Request $request, CommandDispatchService $dispatcher): JsonResponse
    {
        $data = $request->validate([
            'device' => ['required', Rule::in(['door', 'pump', 'watering_mode', 'led', 'buzzer'])],
            'action' => ['required', Rule::in(['open', 'close', 'on', 'off', 'auto', 'manual', 'toggle', 'beep'])],
            'value' => ['nullable'],
        ]);
        $valid = match ($data['device']) {
            'door' => in_array($data['action'], ['open', 'close'], true),
            'pump' => in_array($data['action'], ['on', 'off'], true),
            'watering_mode' => in_array($data['action'], ['auto', 'manual'], true),
            'led' => in_array($data['action'], ['on', 'off', 'toggle'], true),
            'buzzer' => in_array($data['action'], ['on', 'off', 'beep'], true),
            default => false,
        };
        if (!$valid) return $this->failure('Kombinasi perangkat dan aksi tidak valid.');

        $user = $request->user();
        $deviceKey = $user->primaryDevice()->device_key;
        if ($data['device'] === 'pump' && $data['action'] === 'on') {
            $latest = SensorReading::where('device_key', $deviceKey)->latest('recorded_at')->first();
            if ((($latest?->payload ?? [])['soil_sensor'] ?? null) === 'ERROR' || (($latest?->payload ?? [])['watering_lockout'] ?? false)) {
                return $this->failure('Pompa ditolak: sensor tanah bermasalah atau safety lock aktif.', 422);
            }
        }
        $result = $dispatcher->dispatch(
            $user, $data['device'].'.'.$data['action'],
            ['device' => $data['device'], 'action' => $data['action'], 'value' => $data['value'] ?? null, 'source' => 'android-native'],
            isset($data['value']) && is_scalar($data['value']) ? (string) $data['value'] : null,
            $deviceKey
        );
        if (!$result['delivered']) return $this->failure('Perintah gagal dikirim: '.($result['error'] ?? 'transport unavailable'), 503);
        return $this->success(['transport' => $result['transport'], 'command_id' => $result['command']->id], 'Perintah dikirim ke ESP32.');
    }

    public function automation(Request $request): JsonResponse
    {
        $user = $request->user();
        AutomationRule::ensureDefaultsForUser($user);
        return $this->success([
            'rules' => $user->automationRules()->orderBy('id')->get(),
            'schedules' => $user->schedules()->with('lamp:id,name,lamp_key,room,gpio_pin,is_on')->orderBy('run_time')->get(),
        ]);
    }

    public function updateRule(Request $request, AutomationRule $rule, CommandDispatchService $dispatcher): JsonResponse
    {
        abort_unless($rule->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'threshold' => ['nullable', 'integer', 'between:5,80'],
            'close_after_seconds' => ['nullable', 'integer', 'between:3,120'],
            'max_runtime_seconds' => ['nullable', 'integer', 'between:5,300'],
        ]);
        $config = $rule->config ?? [];
        if (isset($data['threshold'])) $config['soil_threshold'] = (int) $data['threshold'];
        if (isset($data['close_after_seconds'])) $config['close_after_seconds'] = (int) $data['close_after_seconds'];
        if (isset($data['max_runtime_seconds'])) $config['max_runtime_seconds'] = (int) $data['max_runtime_seconds'];
        $rule->update(['enabled' => (bool) $data['enabled'], 'config' => $config]);
        $result = $dispatcher->dispatch(
            $request->user(), 'automation.'.$rule->rule_key,
            ['device' => 'automation', 'action' => 'configure', 'rule' => $rule->rule_key, 'enabled' => (bool) $data['enabled'], 'config' => $config, 'source' => 'android-native'],
            $data['enabled'] ? 'enabled' : 'disabled', $request->user()->primaryDevice()->device_key
        );
        return $this->success($rule->fresh(), $result['delivered'] ? 'Aturan otomasi diperbarui.' : 'Aturan tersimpan, tetapi belum terkirim ke perangkat.', $result['delivered'] ? 200 : 503);
    }

    public function createSchedule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'target_type' => ['required', Rule::in(['lamp', 'lamp_all', 'pump', 'door'])],
            'smart_lamp_id' => ['nullable', 'integer'],
            'action' => ['required', Rule::in(['on', 'off', 'open', 'close'])],
            'run_time' => ['required', 'regex:/^([01]\\d|2[0-3]):[0-5]\\d$/'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
        ]);
        $user = $request->user();
        if ($user->schedules()->count() >= 20) return $this->failure('Maksimal 20 jadwal otomatis per akun.');
        $lampId = null;
        if ($data['target_type'] === 'lamp') {
            $lamp = $user->lamps()->whereKey($data['smart_lamp_id'] ?? 0)->first();
            if (!$lamp) return $this->failure('Pilih lampu yang valid.');
            $lampId = $lamp->id;
        }
        if ($data['target_type'] === 'door' && !in_array($data['action'], ['open', 'close'], true)) return $this->failure('Aksi pintu harus open atau close.');
        if ($data['target_type'] !== 'door' && !in_array($data['action'], ['on', 'off'], true)) return $this->failure('Aksi perangkat harus on atau off.');
        $days = !empty($data['days_of_week']) ? array_values(array_unique(array_map('intval', $data['days_of_week']))) : [1, 2, 3, 4, 5, 6, 7];
        $schedule = $user->schedules()->create([
            'device_key' => $user->primaryDevice()->device_key,
            'name' => trim($data['name']),
            'target_type' => $data['target_type'],
            'smart_lamp_id' => $lampId,
            'action' => $data['action'],
            'run_time' => $data['run_time'],
            'days_of_week' => $days,
            'enabled' => true,
        ]);
        return $this->success($schedule->load('lamp'), 'Jadwal berhasil dibuat.', 201);
    }

    public function toggleSchedule(Request $request, \App\Models\DeviceSchedule $schedule): JsonResponse
    {
        abort_unless($schedule->user_id === $request->user()->id, 404);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $schedule->update(['enabled' => (bool) $data['enabled']]);
        return $this->success($schedule->fresh()->load('lamp'), 'Status jadwal diperbarui.');
    }

    public function deleteSchedule(Request $request, \App\Models\DeviceSchedule $schedule): JsonResponse
    {
        abort_unless($schedule->user_id === $request->user()->id, 404);
        $schedule->delete();
        return $this->success(['deleted' => true], 'Jadwal dihapus.');
    }

    public function activity(Request $request): JsonResponse
    {
        $status = $request->string('status')->toString();
        $query = $request->user()->commands()->latest();
        if (in_array($status, ['queued', 'published', 'acknowledged', 'failed'], true)) $query->where('status', $status);
        $grouped = $request->user()->commands()->selectRaw('status, COUNT(*) AS cnt')->groupBy('status')->pluck('cnt', 'status');
        return $this->success([
            'commands' => $query->limit(50)->get(),
            'counts' => [
                'all' => (int) $grouped->sum(),
                'acknowledged' => (int) ($grouped['acknowledged'] ?? 0),
                'published' => (int) ($grouped['published'] ?? 0),
                'queued' => (int) ($grouped['queued'] ?? 0),
                'failed' => (int) ($grouped['failed'] ?? 0),
            ],
        ]);
    }

    public function retryCommand(Request $request, DeviceCommand $command, CommandDispatchService $dispatcher): JsonResponse
    {
        abort_unless($command->user_id === $request->user()->id, 404);
        $payload = is_array($command->payload) ? $command->payload : [];
        unset($payload['request_id'], $payload['issued_at']);
        $payload['retried_from'] = $command->request_id;
        $payload['source'] = 'android-native-retry';
        $result = $dispatcher->dispatch($request->user(), $command->action, $payload, $command->value, $command->device_key);
        if (!$result['delivered']) return $this->failure('Gagal mengirim ulang perintah.', 503);
        return $this->success(['command_id' => $result['command']->id, 'transport' => $result['transport']], 'Perintah dikirim ulang.');
    }

    public function debug(Request $request, DiagnosticsService $diagnostics): JsonResponse
    {
        $keys = $request->user()->ownedDeviceKeys();
        $query = DeviceLog::whereIn('device_key', $keys);
        $level = $request->string('level')->toString();
        if (in_array($level, ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'], true)) $query->where('level', $level);
        $status = $request->string('status')->toString();
        if ($status === 'open') $query->whereNull('resolved_at');
        elseif ($status === 'resolved') $query->whereNotNull('resolved_at');
        if ($request->filled('q')) {
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $request->string('q')->toString());
            $term = '%'.$escaped.'%';
            $query->where(fn ($builder) => $builder->where('code', $operator, $term)
                ->orWhere('message', $operator, $term)->orWhere('module', $operator, $term));
        }
        $logs = $query->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')->latest('occurred_at')->limit(50)->get();
        $agg = DeviceLog::whereIn('device_key', $keys)->selectRaw("SUM(CASE WHEN resolved_at IS NULL AND level IN ('error','critical','alert','emergency') THEN 1 ELSE 0 END) AS err_cnt, SUM(CASE WHEN resolved_at IS NULL AND level = 'warning' THEN 1 ELSE 0 END) AS warn_cnt, SUM(CASE WHEN resolved_at IS NULL AND level IN ('info','debug') THEN 1 ELSE 0 END) AS info_cnt, SUM(CASE WHEN resolved_at IS NOT NULL THEN 1 ELSE 0 END) AS res_cnt")->first();
        $latest = SensorReading::whereIn('device_key', $keys)->latest('recorded_at')->first();
        $online = SensorReading::isDeviceOnline($latest);
        $errors = (int) ($agg->err_cnt ?? 0);
        $warnings = (int) ($agg->warn_cnt ?? 0);
        return $this->success([
            'online' => (bool) $online,
            'health' => $diagnostics->healthReport($latest, (bool) $online, $errors, $warnings),
            'counts' => ['error' => $errors, 'warning' => $warnings, 'info' => (int) ($agg->info_cnt ?? 0), 'resolved' => (int) ($agg->res_cnt ?? 0)],
            'logs' => $logs,
            'broker_status' => $diagnostics->probeMqttBroker(),
        ]);
    }

    public function debugExport(Request $request, DiagnosticsService $diagnostics): JsonResponse
    {
        $user = $request->user();
        $deviceKeys = $user->ownedDeviceKeys();
        $latest = SensorReading::whereIn('device_key', $deviceKeys)->latest('recorded_at')->first();
        $online = SensorReading::isDeviceOnline($latest);
        $openErrors = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')
            ->whereIn('level', ['error', 'critical', 'alert', 'emergency'])->count();
        $openWarnings = DeviceLog::whereIn('device_key', $deviceKeys)->whereNull('resolved_at')
            ->where('level', 'warning')->count();

        return $this->success([
            'exported_at' => now()->toIso8601String(),
            'app' => config('app.name'),
            'devices' => $deviceKeys,
            'esp32_online' => (bool) $online,
            'transport_mode' => config('services.device.transport', 'hybrid'),
            'health' => $diagnostics->healthReport($latest, (bool) $online, $openErrors, $openWarnings),
            'mqtt_broker' => $diagnostics->probeMqttBroker(),
            'latest_telemetry' => $latest,
            'automation_rules' => $user->automationRules()->orderBy('id')->get(),
            'recent_logs' => DeviceLog::whereIn('device_key', $deviceKeys)->latest('occurred_at')->limit(50)->get(),
            'recent_commands' => $user->commands()->latest()->limit(30)->get(),
        ], 'Laporan diagnostik berhasil dibuat.');
    }

    public function recover(Request $request, CommandDispatchService $dispatcher): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['ping_status', 'safe_mode', 'reset_pump_lock', 'reset_door_lockout', 'reinit_sensor', 'restart'])],
            'target' => ['nullable', Rule::in(['all', 'dht', 'soil', 'ultrasonic', 'servo', 'pump', 'door'])],
        ]);
        $result = $dispatcher->dispatch(
            $request->user(), 'system.'.$data['action'],
            ['device' => 'system', 'action' => $data['action'], 'target' => $data['target'] ?? null, 'source' => 'android-native-debug'],
            $data['target'] ?? null, $request->user()->primaryDevice()->device_key
        );
        if (!$result['delivered']) return $this->failure('Perintah pemulihan gagal dikirim.', 503);
        return $this->success(['command_id' => $result['command']->id, 'transport' => $result['transport']], 'Perintah pemulihan dikirim.');
    }

    public function simulate(Request $request, TelemetryIngestionService $ingestion): JsonResponse
    {
        $data = $request->validate(['scenario' => ['required', Rule::in(['normal_telemetry', 'soil_error', 'pump_timeout', 'dht_error', 'door_lockout'])]]);
        $message = $ingestion->simulateScenario($data['scenario'], $request->user()->primaryDevice()->device_key);
        return $this->success(['message' => $message], $message);
    }

    public function resolveLog(Request $request, DeviceLog $log): JsonResponse
    {
        abort_unless(in_array($log->device_key, $request->user()->ownedDeviceKeys(), true), 404);
        $data = $request->validate(['reopen' => ['nullable', 'boolean'], 'resolution_note' => ['nullable', 'string', 'max:255']]);
        if (!empty($data['reopen'])) {
            $log->update(['resolved_at' => null, 'resolved_by' => null, 'resolution_note' => null]);
        } else {
            $log->update(['resolved_at' => now(), 'resolved_by' => $request->user()->id, 'resolution_note' => trim((string) ($data['resolution_note'] ?? '')) ?: 'Ditandai selesai dari aplikasi Android']);
        }
        return $this->success($log->fresh(), !empty($data['reopen']) ? 'Log dibuka kembali.' : 'Log ditandai selesai.');
    }

    public function clearResolvedLogs(Request $request): JsonResponse
    {
        $deleted = DeviceLog::whereIn('device_key', $request->user()->ownedDeviceKeys())->whereNotNull('resolved_at')->delete();
        return $this->success(['deleted' => $deleted], $deleted.' log selesai dihapus.');
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->success($this->publicUser($request->user()));
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
            'alert_on_error' => ['nullable', 'boolean'],
            'alert_on_offline' => ['nullable', 'boolean'],
            'current_password' => ['nullable', 'required_with:new_password', 'string'],
            'new_password' => ['nullable', 'required_with:current_password', 'confirmed', PasswordRule::min(8)],
            'avatar_data' => ['nullable', 'string', 'max:2000000', 'regex:/^data:image\\/(png|jpeg|webp);base64,/'],
        ]);
        if (!empty($data['new_password']) && !Hash::check($data['current_password'], $user->password)) {
            return $this->failure('Password saat ini tidak sesuai.', 422);
        }
        $user->fill([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'telegram_chat_id' => $data['telegram_chat_id'] ?? null,
            'alert_on_error' => $data['alert_on_error'] ?? $user->alert_on_error,
            'alert_on_offline' => $data['alert_on_offline'] ?? $user->alert_on_offline,
        ]);
        $passwordChanged = !empty($data['new_password']);
        if ($passwordChanged) {
            $user->password = $data['new_password'];
        }
        if (!empty($data['avatar_data'])) $user->avatar_data = $data['avatar_data'];
        $user->save();

        if ($passwordChanged) {
            $currentTokenId = $user->currentAccessToken()?->getKey();
            $user->tokens()->when($currentTokenId, fn ($query) => $query->where('id', '!=', $currentTokenId))->delete();
        }
        return $this->success($this->publicUser($user->fresh()), 'Profil berhasil diperbarui.');
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['password' => ['required', 'string']]);
        if (strtolower((string) $user->email) === 'demo@smarthome.test') return $this->failure('Akun demo bersama tidak dapat dihapus.', 403);
        if (!Hash::check($data['password'], $user->password)) return $this->failure('Password konfirmasi tidak sesuai.', 422);
        $keys = $user->devices()->pluck('device_key')->all();
        if ($user->avatar) Storage::disk('public')->delete($user->avatar);

        DB::transaction(function () use ($user, $keys) {
            if ($keys) {
                SensorReading::whereIn('device_key', $keys)->delete();
                DeviceLog::whereIn('device_key', $keys)->delete();
            }
            $user->commands()->delete();
            $user->schedules()->delete();
            $user->automationRules()->delete();
            $user->lamps()->delete();
            $user->tokens()->delete();
            $user->devices()->delete();
            $user->delete();
        });
        return $this->success(['deleted' => true], 'Akun dan data terkait telah dihapus.');
    }
}

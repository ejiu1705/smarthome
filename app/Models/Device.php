<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Device extends Model
{
    protected $fillable = [
        'user_id',
        'device_key',
        'name',
        'token_hash',
        'token_preview',
        'last_seen_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public static function previewToken(string $plain): string
    {
        if (strlen($plain) <= 12) {
            return str_repeat('•', max(4, strlen($plain)));
        }

        return substr($plain, 0, 8).'…'.substr($plain, -4);
    }

    public static function generatePlainToken(): string
    {
        return 'sh_'.bin2hex(random_bytes(20));
    }

    /**
     * Find a registered device matching a raw X-Device-Token header (constant-time comparison).
     */
    public static function findByPlainToken(string $plain): ?self
    {
        if ($plain === '') {
            return null;
        }

        $hash = self::hashToken($plain);
        $device = static::where('token_hash', $hash)->first();

        if ($device && hash_equals((string) $device->token_hash, $hash)) {
            return $device;
        }

        return null;
    }

    /**
     * Ensure every user owns at least one isolated ESP32 device with a unique token.
     *
     * @return array{device:self,plain_token:?string}
     */
    public static function ensureDefaultForUser(User $user): array
    {
        $existing = static::where('user_id', $user->id)->orderBy('id')->first();
        if ($existing) {
            return ['device' => $existing, 'plain_token' => null];
        }

        // First device in the system claims 'esp32-main' (and env token if configured) for seamless upgrade.
        $isPrimarySlotFree = !static::where('device_key', 'esp32-main')->exists();
        $deviceKey = $isPrimarySlotFree ? 'esp32-main' : 'esp32-'.strtolower(Str::random(6));
        $envToken = (string) config('services.device.token', '');
        $plain = ($isPrimarySlotFree && $envToken !== '') ? $envToken : self::generatePlainToken();

        $device = static::create([
            'user_id' => $user->id,
            'device_key' => $deviceKey,
            'name' => 'ESP32 SmartHome',
            'token_hash' => self::hashToken($plain),
            'token_preview' => self::previewToken($plain),
        ]);

        return ['device' => $device, 'plain_token' => $plain];
    }

    /**
     * Rotate this device's secret token and return the new plain token once.
     */
    public function rotateToken(): string
    {
        $plain = self::generatePlainToken();
        $this->update([
            'token_hash' => self::hashToken($plain),
            'token_preview' => self::previewToken($plain),
        ]);

        return $plain;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationRule extends Model
{
    protected $fillable = ['user_id', 'rule_key', 'name', 'description', 'enabled', 'config'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'config' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function ensureDefaultsForUser(User $user): void
    {
        $defaults = [
            [
                'rule_key' => 'auto_watering',
                'name' => 'Penyiraman otomatis',
                'description' => 'Aktifkan pompa saat kelembapan tanah turun melewati ambang batas kering.',
                'enabled' => true,
                'config' => ['soil_threshold' => 35],
            ],
            [
                'rule_key' => 'door_auto_close',
                'name' => 'Tutup pintu otomatis',
                'description' => 'Kunci kembali pintu utama otomatis setelah timer akses selesai.',
                'enabled' => true,
                'config' => ['close_after_seconds' => 5],
            ],
            [
                'rule_key' => 'pump_safety',
                'name' => 'Pengaman pompa',
                'description' => 'Hentikan pompa otomatis saat sensor tidak valid atau durasi maksimum tercapai.',
                'enabled' => true,
                'config' => ['max_runtime_seconds' => 15],
            ],
        ];

        foreach ($defaults as $rule) {
            static::firstOrCreate(
                ['user_id' => $user->id, 'rule_key' => $rule['rule_key']],
                $rule
            );
        }
    }
}

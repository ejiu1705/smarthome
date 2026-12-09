<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmartLamp extends Model
{
    protected $fillable = [
        'user_id',
        'lamp_key',
        'name',
        'room',
        'gpio_pin',
        'is_on',
        'last_toggled_at',
    ];

    protected function casts(): array
    {
        return [
            'gpio_pin' => 'integer',
            'is_on' => 'boolean',
            'last_toggled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Seed default manual lamps (no sensor dependency) for a user if none exist.
     */
    public static function ensureDefaultsForUser(User $user): void
    {
        if (static::where('user_id', $user->id)->exists()) {
            return;
        }

        $defaults = [
            ['lamp_key' => 'lamp_1', 'name' => 'Lampu Ruang Tamu', 'room' => 'Indoor', 'gpio_pin' => 2, 'is_on' => false],
            ['lamp_key' => 'lamp_2', 'name' => 'Lampu Kamar', 'room' => 'Indoor', 'gpio_pin' => 19, 'is_on' => false],
            ['lamp_key' => 'lamp_3', 'name' => 'Lampu Teras', 'room' => 'Outdoor', 'gpio_pin' => 21, 'is_on' => false],
            ['lamp_key' => 'lamp_4', 'name' => 'Lampu Taman', 'room' => 'Outdoor', 'gpio_pin' => 22, 'is_on' => false],
        ];

        foreach ($defaults as $lamp) {
            static::firstOrCreate(
                ['user_id' => $user->id, 'lamp_key' => $lamp['lamp_key']],
                $lamp
            );
        }
    }
}

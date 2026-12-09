<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DeviceSchedule extends Model
{
    protected $fillable = [
        'user_id',
        'device_key',
        'name',
        'target_type',
        'smart_lamp_id',
        'action',
        'run_time',
        'days_of_week',
        'enabled',
        'last_triggered_date',
    ];

    protected function casts(): array
    {
        return [
            'days_of_week' => 'array',
            'enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lamp(): BelongsTo
    {
        return $this->belongsTo(SmartLamp::class, 'smart_lamp_id');
    }

    /**
     * Check whether this schedule is due at the given local Carbon time
     * (within a 2-minute trigger window and not yet triggered today).
     */
    public function isDueAt(Carbon $now): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $today = $now->toDateString();
        if ($this->last_triggered_date === $today) {
            return false;
        }

        $days = $this->days_of_week;
        if (is_array($days) && count($days) > 0) {
            $isoDay = (int) $now->isoWeekday(); // 1=Mon .. 7=Sun
            if (!in_array($isoDay, array_map('intval', $days), true)) {
                return false;
            }
        }

        if (!preg_match('/^(\d{2}):(\d{2})$/', (string) $this->run_time, $m)) {
            return false;
        }

        $scheduled = $now->copy()->setTime((int) $m[1], (int) $m[2], 0);
        $diffSeconds = $now->timestamp - $scheduled->timestamp;

        return $diffSeconds >= 0 && $diffSeconds < 120;
    }

    public function daysLabel(): string
    {
        $days = is_array($this->days_of_week) ? array_map('intval', $this->days_of_week) : [];
        sort($days);
        if (empty($days) || $days === [1, 2, 3, 4, 5, 6, 7]) {
            return 'Setiap hari';
        }
        if ($days === [1, 2, 3, 4, 5]) {
            return 'Senin–Jumat';
        }
        if ($days === [6, 7]) {
            return 'Akhir pekan';
        }
        $names = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

        return implode(', ', array_map(fn ($d) => $names[$d] ?? '', $days));
    }
}

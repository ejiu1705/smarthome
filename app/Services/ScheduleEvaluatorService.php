<?php

namespace App\Services;

use App\Models\DeviceSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleEvaluatorService
{
    public function __construct(private readonly CommandDispatchService $dispatcher)
    {
    }

    /**
     * Evaluate and dispatch any due time-based schedules (serverless-friendly: runs during ESP32 polling or CLI).
     *
     * @return int Number of schedules triggered
     */
    public function evaluateDueSchedules(?string $deviceKey = null, ?Carbon $now = null): int
    {
        $now = ($now ?? now())->copy()->timezone((string) config('app.display_timezone', 'Asia/Jakarta'));
        $today = $now->toDateString();

        $query = DeviceSchedule::with(['user', 'lamp'])
            ->where('enabled', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('last_triggered_date')
                    ->orWhere('last_triggered_date', '!=', $today);
            });

        if ($deviceKey !== null) {
            $query->where('device_key', $deviceKey);
        }

        $candidates = $query->get();
        $triggered = 0;

        foreach ($candidates as $schedule) {
            if (!$schedule->isDueAt($now) || !$schedule->user) {
                continue;
            }

            // Atomic claim so concurrent ESP32 polls never fire a schedule twice in the same day
            $claimed = DB::transaction(function () use ($schedule, $today): bool {
                return DeviceSchedule::whereKey($schedule->id)
                    ->where('enabled', true)
                    ->where(function ($q) use ($today) {
                        $q->whereNull('last_triggered_date')
                            ->orWhere('last_triggered_date', '!=', $today);
                    })
                    ->update(['last_triggered_date' => $today]) === 1;
            });

            if (!$claimed) {
                continue;
            }

            $this->dispatchSchedule($schedule);
            $triggered++;
        }

        return $triggered;
    }

    private function dispatchSchedule(DeviceSchedule $schedule): void
    {
        $user = $schedule->user;
        $deviceKey = $schedule->device_key;

        if ($schedule->target_type === 'lamp' && $schedule->lamp) {
            $nextState = $schedule->action === 'on';
            $schedule->lamp->update(['is_on' => $nextState, 'last_toggled_at' => now()]);
            $this->dispatcher->dispatch(
                $user,
                'lamp.'.$schedule->lamp->lamp_key.'.'.$schedule->action,
                [
                    'device' => 'lamp',
                    'action' => $schedule->action,
                    'target' => $schedule->lamp->lamp_key,
                    'pin' => $schedule->lamp->gpio_pin,
                    'value' => $nextState ? '1' : '0',
                    'source' => 'schedule',
                    'schedule_id' => $schedule->id,
                ],
                'Jadwal '.$schedule->run_time,
                $deviceKey
            );

            return;
        }

        if ($schedule->target_type === 'lamp_all') {
            $nextState = $schedule->action === 'on';
            $lamps = $user->lamps()->orderBy('id')->get();
            $user->lamps()->update(['is_on' => $nextState, 'last_toggled_at' => now()]);
            $pins = $lamps->pluck('gpio_pin')->values()->all();

            $this->dispatcher->dispatch(
                $user,
                'lamp.all.'.$schedule->action,
                [
                    'device' => 'lamp',
                    'action' => $nextState ? 'all_on' : 'all_off',
                    'target' => 'all',
                    'pins' => $pins,
                    'value' => $nextState ? '1' : '0',
                    'source' => 'schedule',
                    'schedule_id' => $schedule->id,
                ],
                'Jadwal '.$schedule->run_time,
                $deviceKey
            );

            return;
        }

        if (in_array($schedule->target_type, ['pump', 'door'], true)) {
            $this->dispatcher->dispatch(
                $user,
                $schedule->target_type.'.'.$schedule->action,
                [
                    'device' => $schedule->target_type,
                    'action' => $schedule->action,
                    'source' => 'schedule',
                    'schedule_id' => $schedule->id,
                ],
                'Jadwal '.$schedule->run_time,
                $deviceKey
            );
        }
    }
}

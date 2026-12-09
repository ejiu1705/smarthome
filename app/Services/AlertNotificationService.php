<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AlertNotificationService
{
    /**
     * Send a free throttled Telegram alert to the device owner when a critical/error log occurs.
     */
    public function notifyDeviceLog(DeviceLog $log): bool
    {
        if (!in_array($log->level, ['warning', 'error', 'critical', 'alert', 'emergency'], true)) {
            return false;
        }

        $botToken = trim((string) config('services.telegram.bot_token', ''));
        if ($botToken === '') {
            return false;
        }

        $device = Device::with('user')->where('device_key', $log->device_key)->first();
        $user = $device?->user;
        if (!$user || !$user->alert_on_error || empty($user->telegram_chat_id)) {
            return false;
        }

        // Throttle per device + error code (max 1 alert per 15 minutes) to prevent spam & protect free-tier quota
        $throttleKey = 'tg_alert:'.$log->device_key.':'.$log->code;
        if (!Cache::add($throttleKey, 1, now()->addMinutes(15))) {
            return false;
        }

        $text = sprintf(
            "SmartHome Alert [%s]\nPerangkat: %s\nKode: %s\nPesan: %s\n\nSaran: %s",
            strtoupper($log->level),
            $device->name.' ('.$log->device_key.')',
            $log->code,
            $log->message,
            $log->suggestion ?: 'Buka menu Debug untuk pemulihan cepat.'
        );

        return $this->sendTelegram($botToken, (string) $user->telegram_chat_id, $text);
    }

    /**
     * Send a manual test notification from the user's Profile page.
     *
     * @return array{ok:bool,message:string}
     */
    public function sendTest(User $user): array
    {
        $botToken = trim((string) config('services.telegram.bot_token', ''));
        if ($botToken === '') {
            return ['ok' => false, 'message' => 'TELEGRAM_BOT_TOKEN belum diatur di environment server (.env / Vercel).'];
        }
        if (empty($user->telegram_chat_id)) {
            return ['ok' => false, 'message' => 'Isi Telegram Chat ID terlebih dahulu lalu simpan profil.'];
        }

        $sent = $this->sendTelegram(
            $botToken,
            (string) $user->telegram_chat_id,
            "SmartHome Tes Notifikasi\nHalo {$user->name}, notifikasi Telegram aktif dan siap melaporkan anomali ESP32 Anda."
        );

        return $sent
            ? ['ok' => true, 'message' => 'Notifikasi tes berhasil dikirim ke Telegram Anda.']
            : ['ok' => false, 'message' => 'Gagal menghubungi API Telegram. Pastikan Chat ID benar dan Anda sudah klik Start pada bot.'];
    }

    private function sendTelegram(string $botToken, string $chatId, string $text): bool
    {
        try {
            $response = Http::timeout(4)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'disable_web_page_preview' => true,
            ]);

            return $response->successful();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}

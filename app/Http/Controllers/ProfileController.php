<?php

namespace App\Http\Controllers;

use App\Models\DeviceLog;
use App\Models\SensorReading;
use App\Services\AlertNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $telegramConfigured = trim((string) config('services.telegram.bot_token', '')) !== '';

        return view('pages.profile', compact('telegramConfigured'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'telegram_chat_id' => ['nullable', 'string', 'max:64', 'regex:/^-?\d+$/'],
            'alert_on_error' => ['nullable', 'boolean'],
            'alert_on_offline' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'required_with:current_password', 'confirmed', Password::min(8)],
        ], [
            'telegram_chat_id.regex' => 'Telegram Chat ID harus berupa angka (contoh: 123456789).',
        ]);

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'telegram_chat_id' => isset($data['telegram_chat_id']) && trim($data['telegram_chat_id']) !== '' ? trim($data['telegram_chat_id']) : null,
            'alert_on_error' => $request->boolean('alert_on_error'),
            'alert_on_offline' => $request->boolean('alert_on_offline'),
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
                $user->avatar = null;
            }
            $user->avatar_data = $this->encodePersistentAvatar($request->file('avatar'));
        }

        $passwordChanged = false;
        if (!empty($data['new_password'])) {
            $user->password = $data['new_password'];
            $passwordChanged = true;
        }

        $user->save();

        if ($passwordChanged) {
            $request->session()->regenerate();
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function testTelegram(Request $request, AlertNotificationService $alerts): RedirectResponse
    {
        $res = $alerts->sendTest($request->user());

        return back()->with($res['ok'] ? 'success' : 'warning', $res['message']);
    }

    /**
     * Permanently delete the authenticated user's account and all owned IoT data (Google Play compliance).
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (strtolower((string) $user->email) === 'demo@smarthome.test') {
            return back()->with('error', 'Akun demo bersama tidak dapat dihapus.');
        }

        $request->validate([
            'delete_password' => ['required', 'current_password'],
        ], [
            'delete_password.current_password' => 'Password konfirmasi tidak sesuai.',
        ]);

        $deviceKeys = $user->devices()->pluck('device_key')->all();
        if (!empty($deviceKeys)) {
            SensorReading::whereIn('device_key', $deviceKeys)->delete();
            DeviceLog::whereIn('device_key', $deviceKeys)->delete();
        }
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Akun dan seluruh data Anda telah dihapus permanen.');
    }

    /**
     * Resize & compress uploaded avatar to 192x192 (~8-15 KB) as a base64 data URI
     * so profile photos persist cleanly on free serverless hosts (Vercel) without paid object storage.
     */
    private function encodePersistentAvatar(UploadedFile $file): string
    {
        $raw = (string) file_get_contents($file->getRealPath());
        $mime = $file->getMimeType() ?: 'image/png';

        if (function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor')) {
            $src = @imagecreatefromstring($raw);
            if ($src) {
                $srcW = imagesx($src);
                $srcH = imagesy($src);
                $side = min($srcW, $srcH);
                $srcX = (int) floor(($srcW - $side) / 2);
                $srcY = (int) floor(($srcH - $side) / 2);

                $dst = imagecreatetruecolor(192, 192);
                $bg = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $bg);
                imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, 192, 192, $side, $side);

                ob_start();
                if (function_exists('imagewebp')) {
                    imagewebp($dst, null, 82);
                    $outMime = 'image/webp';
                } else {
                    imagejpeg($dst, null, 82);
                    $outMime = 'image/jpeg';
                }
                $compressed = (string) ob_get_clean();

                if ($compressed !== '') {
                    return 'data:'.$outMime.';base64,'.base64_encode($compressed);
                }
            }
        }

        return 'data:'.$mime.';base64,'.base64_encode($raw);
    }
}

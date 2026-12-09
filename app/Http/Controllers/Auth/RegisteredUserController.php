<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AutomationRule;
use App\Models\Device;
use App\Models\SmartLamp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisteredUserController extends Controller
{
    public function create()
    {
        abort_unless(config('services.device.allow_registration', true), 403, 'Pendaftaran akun baru sedang dinonaktifkan oleh pemilik rumah.');

        return view('auth.register');
    }

    public function store(Request $request)
    {
        abort_unless(config('services.device.allow_registration', true), 403, 'Pendaftaran akun baru sedang dinonaktifkan oleh pemilik rumah.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);

        $deviceInfo = Device::ensureDefaultForUser($user);
        AutomationRule::ensureDefaultsForUser($user);
        SmartLamp::ensureDefaultsForUser($user);

        Auth::login($user);
        $request->session()->regenerate();

        $redirect = redirect()->route('dashboard')->with('success', 'Akun berhasil dibuat. Perangkat ESP32 pribadi Anda siap digunakan!');
        if (!empty($deviceInfo['plain_token'])) {
            $redirect->with('new_device_token', [
                'device_key' => $deviceInfo['device']->device_key,
                'token' => $deviceInfo['plain_token'],
            ]);
        }

        return $redirect;
    }
}

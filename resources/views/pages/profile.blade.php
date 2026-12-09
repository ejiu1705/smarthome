@extends('layouts.app')
@section('title','Profil')
@section('content')
<div class="page-heading">
    <div>
        <h1>Profil.</h1>
    </div>
</div>

<div class="profile-layout">
    <section class="profile-card profile-summary">
        <div class="profile-avatar-large">
            @if(auth()->user()->avatarUrl())
                <img src="{{ auth()->user()->avatarUrl() }}" alt="Foto profil" width="80" height="80">
            @else
                {{ strtoupper(substr(auth()->user()->name,0,1)) }}
            @endif
        </div>
        <h2>{{ auth()->user()->name }}</h2>
        <p>{{ auth()->user()->email }}</p>
        <div class="profile-summary-line">
            <span>Nomor HP</span>
            <b>{{ auth()->user()->phone ?: '—' }}</b>
        </div>
        <div class="profile-summary-line">
            <span>Terdaftar</span>
            <b>{{ auth()->user()->created_at?->format('d M Y') }}</b>
        </div>
    </section>

    <section class="profile-card">
        <div class="panel-heading">
            <h3>Informasi akun</h3>
        </div>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="form-stack">
            @csrf
            @method('PUT')
            <label>
                Foto profil
                <div class="file-input-wrap">
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp">
                    <small>JPG, PNG, atau WebP · Maks 2&nbsp;MB</small>
                </div>
            </label>
            <label>
                Nama lengkap
                <input name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="100" autocomplete="name">
            </label>
            <label>
                Email
                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required spellcheck="false" autocomplete="email">
            </label>
            <label>
                Nomor HP
                <input name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="08xxxxxxxxxx" autocomplete="tel">
            </label>

            <div class="form-divider"></div>
            <h3 class="form-subheading">Notifikasi Telegram (Gratis)</h3>
            <label>
                Telegram Chat ID <span class="optional">(opsional)</span>
                <input name="telegram_chat_id" value="{{ old('telegram_chat_id', auth()->user()->telegram_chat_id) }}" placeholder="Contoh: 123456789" inputmode="numeric">
            </label>
            <label class="check-line">
                <input type="hidden" name="alert_on_error" value="0">
                <input type="checkbox" name="alert_on_error" value="1" @checked(old('alert_on_error', auth()->user()->alert_on_error))>
                <span>Kirim alert Telegram saat sensor atau ESP32 error</span>
            </label>
            <label class="check-line">
                <input type="hidden" name="alert_on_offline" value="0">
                <input type="checkbox" name="alert_on_offline" value="1" @checked(old('alert_on_offline', auth()->user()->alert_on_offline))>
                <span>Kirim alert saat perangkat offline</span>
            </label>

            <div class="form-divider"></div>
            <h3 class="form-subheading">Ganti password</h3>
            <label>
                Password saat ini
                <div class="password-wrap">
                    <input type="password" id="currentPassword" name="current_password" autocomplete="current-password">
                    <button type="button" class="show-password" data-toggle-password="currentPassword">Lihat</button>
                </div>
            </label>
            <label>
                Password baru
                <div class="password-wrap">
                    <input type="password" id="newPassword" name="new_password" autocomplete="new-password">
                    <button type="button" class="show-password" data-toggle-password="newPassword">Lihat</button>
                </div>
            </label>
            <label>
                Konfirmasi password baru
                <div class="password-wrap">
                    <input type="password" id="newPasswordConfirm" name="new_password_confirmation" autocomplete="new-password">
                    <button type="button" class="show-password" data-toggle-password="newPasswordConfirm">Lihat</button>
                </div>
            </label>

            <button class="button button-primary button-large" type="submit">Simpan perubahan</button>
        </form>

        @if(auth()->user()->telegram_chat_id)
            <form method="POST" action="{{ route('profile.test-telegram') }}" style="margin-top:12px">
                @csrf
                <button class="button button-soft button-small" type="submit">Kirim tes notifikasi Telegram</button>
            </form>
        @endif
    </section>
</div>

<div class="logout-row">
    <div>
        <b>Keluar dari akun</b>
        <div class="legal-inline-links">
            <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a> · <a href="{{ route('legal.terms') }}">Ketentuan Penggunaan</a>
        </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="button button-outline-danger button-small" type="submit">Keluar</button>
    </form>
</div>

@if(strtolower((string) auth()->user()->email) !== 'demo@smarthome.test')
<details class="danger-zone-box">
    <summary><b>Hapus akun permanen</b></summary>
    <p>Menghapus akun akan menghapus seluruh data perangkat ESP32, lampu, jadwal, aturan otomasi, dan riwayat secara permanen.</p>
    <form method="POST" action="{{ route('profile.destroy') }}" class="danger-delete-form" data-confirm="Yakin hapus akun dan semua data Anda secara permanen? Tindakan ini tidak bisa dibatalkan.">
        @csrf
        @method('DELETE')
        <input type="password" name="delete_password" placeholder="Masukkan password untuk konfirmasi" required autocomplete="current-password">
        <button type="submit" class="button button-outline-danger button-small">Hapus permanen</button>
    </form>
</details>
@endif
@endsection

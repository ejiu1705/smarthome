@extends('layouts.app')
@section('title','Profil')
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">PERSONAL SETTINGS</div>
        <h1>Profil akun.</h1>
        <p>Kelola informasi pribadi dan keamanan akun SmartHome Anda.</p>
    </div>
</div>

<div class="profile-layout">
    <section class="profile-card profile-summary">
        <div class="profile-avatar-large">
            @if(auth()->user()->avatar)
                <img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="Foto profil" width="80" height="80">
            @else
                {{ strtoupper(substr(auth()->user()->name,0,1)) }}
            @endif
        </div>
        <h2>{{ auth()->user()->name }}</h2>
        <p>{{ auth()->user()->email }}</p>
        <span class="member-chip">SMART HOME MEMBER</span>
        <div class="profile-summary-line">
            <span>Nomor HP</span>
            <b>{{ auth()->user()->phone ?: 'Belum diatur' }}</b>
        </div>
        <div class="profile-summary-line">
            <span>Terdaftar sejak</span>
            <b>{{ auth()->user()->created_at?->format('d M Y') }}</b>
        </div>
    </section>

    <section class="profile-card">
        <div class="panel-heading">
            <div>
                <h3>Informasi pribadi</h3>
                <p>Perbarui identitas yang terhubung ke akun Anda.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="form-stack">
            @csrf
            @method('PUT')
            <label>
                Foto profil
                <div class="file-input-wrap">
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp">
                    <small>Format JPG, PNG, atau WebP. Maksimal 2 MB.</small>
                </div>
            </label>
            <label>
                Nama lengkap
                <input name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="100">
            </label>
            <label>
                Email address
                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required spellcheck="false">
            </label>
            <label>
                Nomor HP
                <input name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="08xxxxxxxxxx">
            </label>

            <div class="form-divider"></div>
            <div>
                <h3 class="form-subheading">Ganti password</h3>
                <p class="muted small-text">Kosongkan kolom berikut jika tidak ingin mengubah password.</p>
            </div>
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

            <button class="button button-primary button-large" type="submit">Simpan perubahan <span>→</span></button>
        </form>
    </section>
</div>

<div class="logout-row">
    <div>
        <b>Keluar dari akun</b>
        <p>Pastikan semua perubahan profil sudah tersimpan sebelum keluar.</p>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="button button-outline-danger" type="submit">Keluar</button>
    </form>
</div>
@endsection

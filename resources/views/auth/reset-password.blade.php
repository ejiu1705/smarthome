@extends('layouts.guest')
@section('title','Reset password')
@section('content')
<aside class="auth-aside vanta-surface" data-vanta="net">
    <a class="brand" href="{{ route('home') }}" translate="no"><x-brand-mark variant="mint" /><span>smarthome<span class="brand-dot">.</span></span></a>
    <div>
        <h1>Buat password<br><span data-rough="underline" data-rough-color="#74cf9b">baru</span>.</h1>
        <p>Gunakan minimal 8 karakter agar akun SmartHome tetap aman.</p>
    </div>
    <span></span>
</aside>

<main class="auth-main">
    <div class="auth-card">
        <h2>Atur ulang password</h2>

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <div><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="form-stack">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>
                Email
                <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" spellcheck="false">
            </label>
            <label>
                Password baru
                <div class="password-wrap">
                    <input type="password" id="resetPassword" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                    <button type="button" class="show-password" data-toggle-password="resetPassword">Lihat</button>
                </div>
            </label>
            <label>
                Konfirmasi password baru
                <div class="password-wrap">
                    <input type="password" id="resetPasswordConfirm" name="password_confirmation" placeholder="Ulangi password" required autocomplete="new-password">
                    <button type="button" class="show-password" data-toggle-password="resetPasswordConfirm">Lihat</button>
                </div>
            </label>
            <button class="button button-primary button-full button-large" type="submit">Simpan password baru</button>
        </form>
    </div>
</main>
@endsection

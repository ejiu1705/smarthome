@extends('layouts.guest')
@section('title','Masuk')
@section('content')
<aside class="auth-aside">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>smarthome<span class="brand-dot">.</span></span></a>
    <div>
        <div class="eyebrow eyebrow-light">YOUR HOME, IN SYNC</div>
        <h1>Selamat datang<br>kembali.</h1>
        <p>Ruang kendali rumah pintar ESP32 Anda menunggu.</p>
    </div>
    <span class="auth-aside-foot">Smart living starts here.</span>
</aside>

<main class="auth-main">
    <div class="auth-card">
        <div class="eyebrow">AKUN SMART HOME</div>
        <h2>Masuk ke akun</h2>
        <p class="muted">Masukkan detail akun untuk melanjutkan ke ruang kendali.</p>

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <div>
                    <strong>Gagal masuk.</strong>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="form-stack">
            @csrf
            <label>
                Email address
                <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email" spellcheck="false">
            </label>
            <label>
                Password
                <div class="password-wrap">
                    <input type="password" id="loginPassword" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                    <button type="button" class="show-password" data-toggle-password="loginPassword">Lihat</button>
                </div>
            </label>
            <label class="check-line">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya di perangkat ini</span>
            </label>
            <button class="button button-primary button-full button-large" type="submit">Masuk ke dashboard <span>→</span></button>
        </form>

        <div class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Buat akun</a></div>

        <div class="demo-note">
            <b>Akun demo untuk pratinjau</b>
            <span>Email: <code>demo@smarthome.test</code></span>
            <span>Password: <code>password</code></span>
            <small>Data sensor demo ditandai sebagai pratinjau sampai ESP32 tersambung.</small>
        </div>
    </div>
</main>
@endsection

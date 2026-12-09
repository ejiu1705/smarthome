@extends('layouts.guest')
@section('title','Masuk')
@section('content')
<aside class="auth-aside vanta-surface" data-vanta="net">
    <a class="brand" href="{{ route('home') }}" translate="no"><span class="brand-mark">S</span><span>smarthome<span class="brand-dot">.</span></span></a>
    <div>
        <h1>Selamat datang<br><span data-rough="underline" data-rough-color="#74cf9b">kembali</span>.</h1>
        <p>Kendali rumah pintar ESP32 dalam satu tempat.</p>
    </div>
    <span></span>
</aside>

<main class="auth-main">
    <div class="auth-card">
        <h2>Masuk ke akun</h2>

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <div>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="form-stack">
            @csrf
            <label>
                Email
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
                <span>Ingat saya</span>
            </label>
            <button class="button button-primary button-full button-large" type="submit">Masuk</button>
        </form>

        <div class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Buat akun</a></div>

        <div class="demo-note">
            <b>Akun demo</b>
            <span><code>demo@smarthome.test</code> · <code>password</code></span>
        </div>
    </div>
</main>
@endsection

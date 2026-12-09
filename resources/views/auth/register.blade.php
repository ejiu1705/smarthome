@extends('layouts.guest')
@section('title','Buat akun')
@section('content')
<aside class="auth-aside">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>smarthome<span class="brand-dot">.</span></span></a>
    <div>
        <div class="eyebrow eyebrow-light">A BETTER WAY TO LIVE</div>
        <h1>Mulai dari rumah<br>yang lebih pintar.</h1>
        <p>Buat akun dan satukan kendali perangkat rumah Anda.</p>
    </div>
    <span class="auth-aside-foot">One home. One control center.</span>
</aside>

<main class="auth-main">
    <div class="auth-card">
        <div class="eyebrow">REGISTRASI</div>
        <h2>Buat akun baru</h2>
        <p class="muted">Isi data singkat untuk membuat ruang kendali pribadi.</p>

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <div>
                    <strong>Periksa kembali data pendaftaran.</strong>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="form-stack">
            @csrf
            <label>
                Nama lengkap
                <input name="name" value="{{ old('name') }}" placeholder="Nama lengkap Anda" required maxlength="100" autocomplete="name">
            </label>
            <label>
                Email address
                <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email" spellcheck="false">
            </label>
            <label>
                Nomor HP <span class="optional">(opsional)</span>
                <input name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" autocomplete="tel">
            </label>
            <label>
                Password
                <div class="password-wrap">
                    <input type="password" id="regPassword" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                    <button type="button" class="show-password" data-toggle-password="regPassword">Lihat</button>
                </div>
            </label>
            <label>
                Konfirmasi password
                <div class="password-wrap">
                    <input type="password" id="regPasswordConfirm" name="password_confirmation" placeholder="Ulangi password" required autocomplete="new-password">
                    <button type="button" class="show-password" data-toggle-password="regPasswordConfirm">Lihat</button>
                </div>
            </label>
            <label class="check-line">
                <input type="checkbox" name="terms" value="1" required {{ old('terms') ? 'checked' : '' }}>
                <span>Saya setuju menggunakan aplikasi ini secara bertanggung jawab.</span>
            </label>
            <button class="button button-primary button-full button-large" type="submit">Buat akun <span>→</span></button>
        </form>

        <div class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></div>
    </div>
</main>
@endsection

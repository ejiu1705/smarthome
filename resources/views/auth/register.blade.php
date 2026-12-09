@extends('layouts.guest')
@section('title','Buat akun')
@section('content')
<aside class="auth-aside vanta-surface" data-vanta="net">
    <a class="brand" href="{{ route('home') }}" translate="no"><x-brand-mark variant="mint" /><span>smarthome<span class="brand-dot">.</span></span></a>
    <div>
        <h1>Rumah lebih pintar,<br><span data-rough="underline" data-rough-color="#74cf9b">mulai sekarang</span>.</h1>
        <p>Satukan monitoring dan kontrol perangkat rumah Anda.</p>
    </div>
    <span></span>
</aside>

<main class="auth-main">
    <div class="auth-card">
        <h2>Buat akun</h2>

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <div>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="form-stack">
            @csrf
            <label>
                Nama lengkap
                <input name="name" value="{{ old('name') }}" placeholder="Nama Anda" required maxlength="100" autocomplete="name">
            </label>
            <label>
                Email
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
                <span>Saya menyetujui <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Ketentuan Penggunaan</a> &amp; <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>.</span>
            </label>
            <button class="button button-primary button-full button-large" type="submit">Buat akun</button>
        </form>

        <div class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></div>
    </div>
</main>
@endsection

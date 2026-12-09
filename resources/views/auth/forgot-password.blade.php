@extends('layouts.guest')
@section('title','Lupa password')
@section('content')
<aside class="auth-aside vanta-surface" data-vanta="net">
    <a class="brand" href="{{ route('home') }}" translate="no"><x-brand-mark variant="mint" /><span>smarthome<span class="brand-dot">.</span></span></a>
    <div>
        <h1>Pulihkan akses<br><span data-rough="underline" data-rough-color="#74cf9b">akun Anda</span>.</h1>
        <p>Masukkan email terdaftar untuk menerima tautan reset password.</p>
    </div>
    <span></span>
</aside>

<main class="auth-main">
    <div class="auth-card">
        <h2>Lupa password</h2>

        @if(session('status'))
            <div class="flash flash-success" role="status"><span>{{ session('status') }}</span></div>
        @endif

        @if($errors->any())
            <div class="flash flash-error" role="alert">
                <div><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="form-stack">
            @csrf
            <label>
                Email terdaftar
                <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email" spellcheck="false">
            </label>
            <button class="button button-primary button-full button-large" type="submit">Kirim tautan reset</button>
        </form>

        <div class="auth-switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></div>
    </div>
</main>
@endsection

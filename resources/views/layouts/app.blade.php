<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#132238"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="manifest" href="{{ asset('manifest.webmanifest') }}"><link rel="icon" type="image/svg+xml" href="{{ asset('assets/icon.svg') }}?v=9"><link rel="icon" href="{{ asset('favicon.ico') }}?v=9" sizes="any"><link rel="apple-touch-icon" href="{{ asset('assets/icons/icon-192.png') }}?v=9">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title>@yield('title', 'Dashboard') · SmartHome</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v=15">
    @stack('head')
</head>
<body class="app-body" data-sw-url="{{ asset('sw.js') }}">
<a class="skip-link" href="#main-content">Loncat ke konten utama</a>
<div id="navLoader" class="nav-loader" aria-hidden="true"></div>
<div id="scrollProgress" class="scroll-progress" aria-hidden="true"></div>
<div class="app-frame">
    <header class="topbar">
        <a class="brand brand-small" href="{{ route('dashboard') }}" translate="no"><x-brand-mark /><span>smarthome<span class="brand-dot">.</span></span></a>
        <div class="topbar-right">
            <a class="icon-button" href="{{ route('activity') }}" aria-label="Riwayat aktivitas" title="Riwayat aktivitas"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h3l2-7 4 14 2-7h5"/></svg></a>
            <a href="{{ route('profile') }}" class="avatar avatar-top" aria-label="Profil akun">@if(auth()->user()->avatarUrl())<img src="{{ auth()->user()->avatarUrl() }}" alt="Foto profil" width="36" height="36">@else{{ strtoupper(substr(auth()->user()->name,0,1)) }}@endif</a>
        </div>
    </header>
    <main id="main-content" class="app-content">
        <div id="networkBanner" class="network-banner" role="alert" hidden>Koneksi internet terputus — menunggu jaringan kembali…</div>
        @if(session('success'))<div class="flash flash-success" role="status" aria-live="polite"><span>{{ session('success') }}</span></div>@endif
        @if(session('error'))<div class="flash flash-error" role="alert" aria-live="assertive"><span>{{ session('error') }}</span></div>@endif
        @if(session('warning'))<div class="flash flash-warning" role="status" aria-live="polite"><span>{{ session('warning') }}</span></div>@endif
        @if($errors->any())<div class="flash flash-error" role="alert"><div><strong>Periksa kembali input.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
        @yield('content')
    </main>
    <nav class="bottom-nav" aria-label="Navigasi utama">
        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg><span>Beranda</span></a>
        <a href="{{ route('devices') }}" class="nav-item {{ request()->routeIs('devices') ? 'active' : '' }}" @if(request()->routeIs('devices')) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M9 7h6M9 17h6"/></svg><span>Kontrol</span></a>
        <a href="{{ route('automation') }}" class="nav-item {{ request()->routeIs('automation') ? 'active' : '' }}" @if(request()->routeIs('automation')) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1"/><circle cx="12" cy="12" r="4"/></svg><span>Otomasi</span></a>
        <a href="{{ route('debug') }}" class="nav-item {{ request()->routeIs('debug') ? 'active' : '' }}" @if(request()->routeIs('debug')) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 8 4 12l4 4m8-8 4 4-4 4m-2-12-4 16"/></svg><span>Debug</span></a>
        <a href="{{ route('profile') }}" class="nav-item {{ request()->routeIs('profile') ? 'active' : '' }}" @if(request()->routeIs('profile')) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span></a>
    </nav>
</div>
<div id="liveToast" class="live-toast" role="status" aria-live="polite" hidden></div>
<script src="https://cdn.jsdelivr.net/npm/rough-notation@0.5.1/lib/rough-notation.iife.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/lottie-web@5.12.2/build/player/lottie_svg.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js" defer></script>
@stack('scripts')
<script src="{{ asset('assets/motion.js') }}?v=15" defer></script>
<script src="{{ asset('assets/app.js') }}?v=15" defer></script>
</body></html>

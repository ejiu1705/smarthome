<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#132238">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="description" content="SmartHome Control — Kendali rumah pintar ESP32 mobile-first.">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/icon.svg') }}?v=9">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=9" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('assets/icons/icon-192.png') }}?v=9">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title>SmartHome · Rumah dalam kendali</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v=10">
</head>
<body class="landing-body">
<a class="skip-link" href="#main-content">Loncat ke konten utama</a>
<div id="scrollProgress" class="scroll-progress" aria-hidden="true"></div>
<header class="landing-nav">
    <div class="landing-nav-inner">
        <a class="brand" href="{{ route('home') }}" translate="no"><x-brand-mark /><span>smarthome<span class="brand-dot">.</span></span></a>
        <nav class="landing-links" aria-label="Navigasi utama">
            <a class="nav-anchor" href="#fitur">Fitur</a>
            <a class="nav-anchor" href="#cara-kerja">Cara kerja</a>
            <a class="button button-outline button-small" href="{{ route('login') }}">Masuk</a>
            <a class="button button-primary button-small" href="{{ route('register') }}">Daftar</a>
        </nav>
    </div>
</header>

<main id="main-content">
<section class="hero-section vanta-surface" data-vanta="net">
    <div class="hero-copy">
        <h1>Rumah nyaman.<br><span data-rough="underline" data-rough-color="#74cf9b">Kendali di tangan.</span></h1>
        <p class="hero-lead">Pantau sensor, kontrol pintu, pompa, dan otomasi ESP32 dari satu aplikasi mobile-first.</p>
        <div class="hero-actions">
            <a class="button button-primary button-large" href="{{ route('register') }}">Mulai gratis</a>
            <a class="text-link text-link-light" href="{{ route('login') }}">Masuk</a>
        </div>
    </div>
    <div class="hero-visual">
        <div class="device-glow"></div>
        <div class="phone-mock">
            <div class="phone-island"></div>
            <div class="phone-screen">
                <div class="mock-top"><span>09:41</span><span>5G</span></div>
                <div class="mock-name">SmartHome</div>
                <div class="mock-status"><span class="lottie-slot lottie-sm" data-lottie-src="{{ asset('assets/lottie/iot-pulse.json') }}?v=12" aria-hidden="true"></span> Online</div>
                <div class="mock-weather">
                    <div>
                        <small>Suhu</small>
                        <strong>28.4°<small>C</small></strong>
                    </div>
                    <x-icon name="sun" class="sun-icon" />
                </div>
                <div class="mock-grid">
                    <div class="mock-tile">
                        <x-icon name="door" class="mock-icon" />
                        <small>Pintu</small>
                        <b>Terkunci</b>
                        <i class="toggle-mini"></i>
                    </div>
                    <div class="mock-tile">
                        <x-icon name="sprout" class="mock-icon" />
                        <small>Pompa</small>
                        <b>Otomatis</b>
                        <i class="toggle-mini on"></i>
                    </div>
                    <div class="mock-tile">
                        <x-icon name="droplet" class="mock-icon" />
                        <small>Tanah</small>
                        <b>46%</b>
                        <div class="mock-meter"><i></i></div>
                    </div>
                    <div class="mock-tile">
                        <x-icon name="sun" class="mock-icon" />
                        <small>Cahaya</small>
                        <b>61%</b>
                        <div class="mock-meter light-meter"><i></i></div>
                    </div>
                </div>
                <div class="mock-bottom">
                    <x-icon name="door" class="mock-nav-icon active" />
                    <x-icon name="sliders" class="mock-nav-icon" />
                    <x-icon name="clock" class="mock-nav-icon" />
                    <x-icon name="code" class="mock-nav-icon" />
                    <x-icon name="user" class="mock-nav-icon" />
                </div>
            </div>
        </div>
        <div class="float-card float-card-one">
            <span class="float-icon green"><x-icon name="check" /></span>
            <div><b>Pintu terkunci</b><small>Indoor aman</small></div>
        </div>
        <div class="float-card float-card-two">
            <span class="float-icon blue"><x-icon name="activity" /></span>
            <div><b>Tanah 46%</b><small>Mode otomatis</small></div>
        </div>
    </div>
</section>

<section class="feature-section" id="fitur">
    <div class="section-heading">
        <h2>Semua kendali rumah<br>dalam <span data-rough="highlight" data-rough-color="rgba(180,235,201,0.55)">satu layar</span>.</h2>
    </div>
    <div class="feature-grid">
        <article class="feature-card">
            <div class="feature-icon icon-green"><x-icon name="door" /></div>
            <h3>Keamanan pintu</h3>
            <p>Buka, kunci, dan pantau deteksi orang dari jarak jauh.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-blue"><x-icon name="sprout" /></div>
            <h3>Smart garden</h3>
            <p>Pantau kelembapan tanah dan atur penyiraman otomatis.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-purple"><x-icon name="radar" /></div>
            <h3>Kontrol jarak jauh</h3>
            <p>Terhubung ke ESP32 lewat MQTT maupun HTTP.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-orange"><x-icon name="code" /></div>
            <h3>Debug &amp; pemulihan</h3>
            <p>Deteksi anomali otomatis dengan tombol pemulihan cepat.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-yellow"><x-icon name="clock" /></div>
            <h3>Otomasi &amp; riwayat</h3>
            <p>Atur ambang sensor, timer pengaman, dan status ACK.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-pink"><x-icon name="user" /></div>
            <h3>Mobile-first PWA</h3>
            <p>Ringan di ponsel dengan navigasi tab bawah.</p>
        </article>
    </div>
</section>

<section class="how-section" id="cara-kerja">
    <div class="how-copy">
        <h2>Siap dipakai dalam<br><span data-rough="underline" data-rough-color="#2c8f5c">tiga langkah</span>.</h2>
        <a class="button button-dark" href="{{ route('register') }}">Buat akun</a>
    </div>
    <div class="how-steps">
        <div class="step-row">
            <span class="step-number">01</span>
            <div><b>Buat akun</b><p>Masuk ke ruang kendali Anda.</p></div>
        </div>
        <div class="step-row">
            <span class="step-number">02</span>
            <div><b>Hubungkan ESP32</b><p>Atur Wi-Fi, URL server, dan token perangkat.</p></div>
        </div>
        <div class="step-row">
            <span class="step-number">03</span>
            <div><b>Kendalikan</b><p>Pantau sensor dan kontrol perangkat dari mana saja.</p></div>
        </div>
    </div>
</section>
</main>

<footer class="landing-footer">
    <a class="brand" href="{{ route('home') }}" translate="no"><x-brand-mark /><span>smarthome<span class="brand-dot">.</span></span></a>
    <div class="footer-meta">
        <a href="{{ route('legal.privacy') }}">Privasi</a>
        <a href="{{ route('legal.terms') }}">Ketentuan</a>
        <span>© {{ date('Y') }} SmartHome</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/three@0.134.0/build/three.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/vanta@0.5.24/dist/vanta.net.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/rough-notation@0.5.1/lib/rough-notation.iife.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/lottie-web@5.12.2/build/player/lottie_svg.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js" defer></script>
<script src="{{ asset('assets/motion.js') }}?v=10" defer></script>
</body>
</html>

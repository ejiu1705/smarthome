<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#101b2b">
    <meta name="description" content="SmartHome Control — Kendali rumah pintar ESP32 mobile-first dengan monitoring real-time, otomasi, kontrol jarak jauh, dan diagnostik pemulihan cepat.">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title>SmartHome · Rumah dalam kendali</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v=4">
</head>
<body class="landing-body">
<a class="skip-link" href="#main-content">Loncat ke konten utama</a>
<div id="scrollProgress" class="scroll-progress" aria-hidden="true"></div>
<header class="landing-nav">
    <div class="landing-nav-inner">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>smarthome<span class="brand-dot">.</span></span></a>
        <nav class="landing-links" aria-label="Navigasi utama">
            <a class="nav-anchor" href="#fitur">Fitur</a>
            <a class="nav-anchor" href="#cara-kerja">Cara kerja</a>
            <a class="button button-outline button-small" href="{{ route('login') }}">Masuk</a>
            <a class="button button-primary button-small" href="{{ route('register') }}">Mulai sekarang</a>
        </nav>
    </div>
</header>

<main id="main-content">
<section class="hero-section">
    <div class="hero-copy">
        <div class="eyebrow eyebrow-light"><span class="pulse-dot"></span> SMART LIVING, SIMPLIFIED</div>
        <h1>Rumah nyaman.<br><span>Kendali di tangan.</span></h1>
        <p class="hero-lead">Pantau kondisi rumah, atur perangkat ESP32 dari jarak jauh, dan kelola keamanan serta penyiraman tanaman dari satu aplikasi yang halus dan responsif di ponsel.</p>
        <div class="hero-actions">
            <a class="button button-primary button-large" href="{{ route('register') }}">Buat akun gratis <span>↗</span></a>
            <a class="text-link text-link-light" href="{{ route('login') }}">Saya sudah punya akun</a>
        </div>
        <div class="hero-proof">
            <div class="proof-avatars"><span>H</span><span>I</span><span>O</span></div>
            <span>Kontrol indoor &amp; outdoor · Hybrid MQTT + HTTP Remote</span>
        </div>
    </div>
    <div class="hero-visual">
        <div class="device-glow"></div>
        <div class="phone-mock">
            <div class="phone-island"></div>
            <div class="phone-screen">
                <div class="mock-top"><span>09:41</span><span>5G · 100%</span></div>
                <div class="mock-greeting">Selamat pagi,</div>
                <div class="mock-name">Rumah Pintar</div>
                <div class="mock-status"><span class="pulse-dot"></span> Semua sistem terhubung</div>
                <div class="mock-weather">
                    <div>
                        <small>SUHU RUANGAN</small>
                        <strong>28.4°<small>C</small></strong>
                        <span>Terasa nyaman</span>
                    </div>
                    <x-icon name="sun" class="sun-icon" />
                </div>
                <div class="mock-grid">
                    <div class="mock-tile">
                        <x-icon name="door" class="mock-icon" />
                        <small>Pintu utama</small>
                        <b>Terkunci</b>
                        <i class="toggle-mini"></i>
                    </div>
                    <div class="mock-tile">
                        <x-icon name="sprout" class="mock-icon" />
                        <small>Penyiraman</small>
                        <b>Otomatis</b>
                        <i class="toggle-mini on"></i>
                    </div>
                    <div class="mock-tile">
                        <x-icon name="droplet" class="mock-icon" />
                        <small>Kelembapan</small>
                        <b>46%</b>
                        <div class="mock-meter"><i></i></div>
                    </div>
                    <div class="mock-tile">
                        <x-icon name="sun" class="mock-icon" />
                        <small>Cahaya</small>
                        <b>Normal</b>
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
            <div><b>Keamanan aktif</b><small>Pintu terkunci aman</small></div>
        </div>
        <div class="float-card float-card-two">
            <span class="float-icon blue"><x-icon name="activity" /></span>
            <div><b>Tanaman terpantau</b><small>Kelembapan tanah ideal</small></div>
        </div>
    </div>
</section>

<section class="feature-section" id="fitur">
    <div class="section-heading">
        <div class="eyebrow">SATU APLIKASI, BANYAK KEMUDAHAN</div>
        <h2>Semua kebutuhan rumah<br>ada dalam genggaman.</h2>
        <p>Kontrol harian dibuat sederhana. Informasi penting tetap terlihat jelas tanpa memenuhi layar ponsel.</p>
    </div>
    <div class="feature-grid">
        <article class="feature-card">
            <div class="feature-icon icon-green"><x-icon name="door" /></div>
            <h3>Keamanan pintu</h3>
            <p>Pantau status pintu, deteksi keberadaan orang, dan kelola akses jarak jauh dari satu pusat kontrol.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-blue"><x-icon name="sprout" /></div>
            <h3>Smart garden</h3>
            <p>Monitor kelembapan tanah, suhu, dan cahaya. Aktifkan penyiraman otomatis dengan batas aman.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-purple"><x-icon name="radar" /></div>
            <h3>Kontrol jarak jauh</h3>
            <p>Hybrid MQTT + HTTP Remote Queue memastikan ESP32 tetap bisa dikontrol dari jaringan lokal maupun internet.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-orange"><x-icon name="code" /></div>
            <h3>Debug &amp; Pemulihan</h3>
            <p>Auto-deteksi anomali, auto-heal, tombol Quick Recovery ESP32, ekspor diagnostik JSON, dan simulator uji coba.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-yellow"><x-icon name="clock" /></div>
            <h3>Otomasi &amp; riwayat</h3>
            <p>Atur ambang kelembapan, timer tutup pintu, safety timeout pompa, serta riwayat perintah dengan tombol retry.</p>
        </article>
        <article class="feature-card">
            <div class="feature-icon icon-pink"><x-icon name="user" /></div>
            <h3>Akun personal</h3>
            <p>Kelola nama, email, nomor telepon, foto profil, dan keamanan akun dengan dukungan PWA mobile-first.</p>
        </article>
    </div>
</section>

<section class="how-section" id="cara-kerja">
    <div class="how-copy">
        <div class="eyebrow">MULAI DENGAN MUDAH</div>
        <h2>Rumah terhubung,<br>tanpa alur rumit.</h2>
        <p>Hubungkan ESP32 ke Wi-Fi dan server SmartHome. Dashboard akan menerima telemetri secara real-time lalu mengirim perintah kontrol dengan pelacakan ACK.</p>
        <a class="button button-dark" href="{{ route('register') }}">Mulai siapkan SmartHome <span>↗</span></a>
    </div>
    <div class="how-steps">
        <div class="step-row">
            <span class="step-number">01</span>
            <div><b>Buat akun</b><p>Daftar lalu masuk ke ruang kendali pribadi Anda.</p></div>
        </div>
        <div class="step-row">
            <span class="step-number">02</span>
            <div><b>Hubungkan ESP32</b><p>Unggah sketch Arduino ESP32, atur Wi-Fi, URL server, dan device token.</p></div>
        </div>
        <div class="step-row">
            <span class="step-number">03</span>
            <div><b>Kendalikan dari mana saja</b><p>Pantau sensor, kontrol aktuator, kelola otomasi, dan pulihkan error secara instan.</p></div>
        </div>
    </div>
</section>
</main>

<footer class="landing-footer">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>smarthome<span class="brand-dot">.</span></span></a>
    <span>© {{ date('Y') }} SmartHome Control. Built for connected living.</span>
</footer>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js" defer></script>
<script src="{{ asset('assets/motion.js') }}?v=4" defer></script>
</body>
</html>

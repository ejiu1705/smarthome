<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#132238">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/icon.svg') }}?v=15">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=15" sizes="any">
    <title>{{ $title }} · SmartHome</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v=15">
</head>
<body class="app-body">
<header class="topbar">
    <a class="brand brand-small" href="{{ auth()->check() ? route('dashboard') : route('home') }}" translate="no">
        <x-brand-mark /><span>smarthome<span class="brand-dot">.</span></span>
    </a>
    <a class="button button-soft button-small" href="{{ auth()->check() ? route('dashboard') : route('home') }}">Kembali</a>
</header>

<main class="legal-main">
    <article class="legal-card">
        <h1>{{ $title }}</h1>
        <p class="legal-updated">Terakhir diperbarui: {{ $updatedAt }}</p>

        @if($doc === 'privacy')
            <h2>1. Data yang Kami Simpan</h2>
            <p>SmartHome hanya menyimpan data yang diperlukan untuk menjalankan akun dan mengontrol perangkat ESP32 Anda:</p>
            <ul>
                <li><strong>Informasi akun:</strong> nama, alamat email, password terenkripsi (bcrypt), serta nomor HP dan foto profil jika Anda memilih mengisinya.</li>
                <li><strong>Data perangkat &amp; sensor:</strong> identitas perangkat (<code>device_key</code>), token perangkat dalam bentuk hash SHA-256, daftar lampu/pin GPIO, aturan otomasi, jadwal timer, riwayat telemetri sensor, perintah kontrol, dan log diagnostik.</li>
                <li><strong>Notifikasi opsional:</strong> Telegram Chat ID apabila Anda mengaktifkan alert Telegram secara sukarela.</li>
            </ul>

            <h2>2. Penggunaan Data &amp; Privasi</h2>
            <p>Data Anda digunakan semata-mata untuk menampilkan status sensor, mengirim perintah ke ESP32 milik Anda, dan mengirim notifikasi anomali yang Anda aktifkan. Kami <strong>tidak menjual</strong> data pengguna, tidak memasang pelacak iklan pihak ketiga, dan tidak mengakses kamera, mikrofon, kontak, maupun lokasi GPS perangkat Android Anda.</p>

            <h2>3. Retensi &amp; Keamanan Data</h2>
            <p>Seluruh komunikasi web, aplikasi Android, dan API perangkat dienkripsi menggunakan HTTPS/TLS. Data telemetri lama dihapus otomatis secara berkala (14 hari untuk telemetri, 30 hari untuk log selesai dan riwayat perintah) agar penyimpanan tetap ringkas dan aman.</p>

            <h2>4. Penghapusan Akun &amp; Data</h2>
            <p>Anda dapat menghapus akun beserta seluruh data perangkat, lampu, jadwal, aturan otomasi, dan riwayat perintah kapan saja secara mandiri melalui menu <strong>Profil → Hapus akun permanen</strong> di dalam web maupun aplikasi Android.</p>
        @else
            <h2>1. Ruang Lingkup Layanan</h2>
            <p>SmartHome adalah aplikasi web dan Android untuk memantau sensor serta mengontrol perangkat mikrokontroler ESP32 (lampu, pintu, pompa air, buzzer, dan otomasi rumah) dari jarak jauh.</p>

            <h2>2. Tanggung Jawab Keselamatan Perangkat Keras</h2>
            <p>Pengguna bertanggung jawab penuh atas instalasi listrik, kabel relay, catu daya, dan rangkaian perangkat keras ESP32 di rumah masing-masing. Pastikan jalur arus AC/pompa memakai pengaman listrik (MCB/relay terisolasi) dan fitur pengaman durasi pompa tetap aktif di firmware.</p>

            <h2>3. Keamanan Akun &amp; Token Perangkat</h2>
            <p>Jaga kerahasiaan password akun serta <code>X-Device-Token</code> ESP32 Anda. Jika token perangkat diduga bocor, segera lakukan <strong>Rotate token</strong> melalui halaman Kontrol → Perangkat &amp; Token ESP32.</p>

            <h2>4. Ketersediaan Layanan</h2>
            <p>Layanan web berjalan pada infrastruktur cloud publik dan bergantung pada koneksi internet pengguna serta jaringan Wi-Fi ESP32. Pengembang tidak bertanggung jawab atas gangguan jaringan atau kerusakan perangkat keras akibat salah pemasangan rangkaian.</p>
        @endif

        <div class="legal-foot-links">
            <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
            <span>·</span>
            <a href="{{ route('legal.terms') }}">Ketentuan Penggunaan</a>
        </div>
    </article>
</main>
</body>
</html>

# SmartHome Control — Laravel 13 + Hybrid MQTT/HTTP + ESP32

Aplikasi web mobile-first untuk memantau, mengontrol jarak jauh, mengotomasi, dan mendiagnosis satu perangkat **ESP32 SmartHome (indoor + outdoor)**. Dibangun dengan Laravel 13, Blade, CSS/JS native + **GSAP 3 + ScrollTrigger + Lenis Smooth Scroll**, mendukung **MySQL, PostgreSQL, maupun SQLite**, dan siap di-deploy ke **Vercel** melalui `Dockerfile.vercel`.

## Fitur Utama

- **Landing Page & Auth Modern:** Landing page interaktif dengan GSAP ScrollTrigger & Lenis Smooth Scroll, registrasi (otomatis menginisialisasi aturan otomasi default), login, logout, dan session authentication.
- **Dashboard Real-Time:** Skor Kesehatan Sistem (0–100%), kualitas sinyal Wi-Fi (dBm), banner peringatan error aktif, 4 kartu sensor (suhu, kelembapan udara, kelembapan tanah, cahaya), status aktuator, serta grafik tren SVG 12 jam yang memperbarui otomatis setiap 5 detik.
- **Kontrol Jarak Jauh Hybrid (MQTT + HTTP Queue):** Kontrol pintu utama (buka/kunci), pompa air (nyala/mati), LED indikator, buzzer peringatan, dan mode penyiraman AUTO/MANUAL — berjalan baik melalui MQTT broker maupun antrean perintah HTTP jarak jauh (*tanpa wajib Mosquitto*).
- **Otomasi Rumah:** Konfigurasi ambang kelembapan tanah (`soil_threshold`), timer kunci pintu otomatis (`close_after_seconds`), dan pengaman durasi pompa (`max_runtime_seconds`), tersinkron ke ESP32 dengan pelacakan ACK.
- **Debug & Recovery Center:** Auto-deteksi anomali & auto-heal pada telemetri, status broker MQTT live, tombol *Quick Recovery* ke ESP32 (`ping_status`, `safe_mode`, `reset_pump_lock`, `reset_door_lockout`, `reinit_sensor`, `restart`), manajemen status log (`Aktif`/`Selesai`), ekspor laporan diagnostik JSON, dan **Simulator Uji Coba ESP32** langsung dari browser.
- **Aktivitas & Profil:** Riwayat perintah dengan filter status & tombol **Kirim Ulang (Retry)** untuk perintah gagal, profil pengguna dengan upload foto, PWA manifest, dan Service Worker (`sw.js`).

## Instalasi Lokal (Laragon / Windows)

1. Pastikan PHP **8.3+** dan Composer 2 aktif.
2. Buat database `smarthome` di MySQL (`127.0.0.1:3306`) atau PostgreSQL (`127.0.0.1:5432`).
3. Jalankan perintah berikut di folder project:

```bash
composer install
copy .env.example .env
php artisan key:generate
```

4. Sesuaikan `.env` (contoh MySQL Laragon):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smarthome
DB_USERNAME=root
DB_PASSWORD=
IOT_DEVICE_TOKEN=ganti-dengan-token-random-panjang
IOT_COMMAND_TRANSPORT=hybrid
```

5. Jalankan migrasi, seeder, storage link, dan server:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

Buka `http://127.0.0.1:8000`.

### Akun Demo

- **Email:** `demo@smarthome.test`
- **Password:** `password`

## Koneksi ESP32 (Arduino IDE — Kontrol Jarak Jauh)

Gunakan sketch siap-upload di [`firmware/esp32_smarthome_remote.ino`](firmware/esp32_smarthome_remote.ino) (hanya butuh ESP32 Board Package + library `ArduinoJson`):

1. Isi `WIFI_SSID` dan `WIFI_PASSWORD` (Wi-Fi 2.4 GHz).
2. Isi `SERVER_BASE_URL` (IP LAN lokal `http://192.168.x.x:8000` atau URL HTTPS produksi Vercel).
3. Isi `DEVICE_TOKEN` sesuai `IOT_DEVICE_TOKEN` di `.env` / Environment Variables server.
4. Upload ke ESP32 dan pantau Serial Monitor `115200 baud`.

### Endpoint API ESP32 (Header wajib: `X-Device-Token`)

| Method | Endpoint | Fungsi |
|---|---|---|
| `POST` | `/api/v1/device/telemetry` | Kirim data sensor & langsung menerima `pending_commands` |
| `GET` | `/api/v1/device/commands` | Tarik antrean perintah jarak jauh |
| `POST` | `/api/v1/device/ack` | Konfirmasi perintah diterima/ditolak oleh ESP32 |
| `POST` | `/api/v1/device/log` | Kirim log debug/error ke Debug Center |
| `GET` | `/api/v1/device/config` | Sinkronisasi aturan otomasi saat ESP32 boot |

*(Jika ingin memakai MQTT broker lokal, jalankan `mosquitto -c mosquitto/mosquitto.conf -v` dan `php artisan smarthome:mqtt-listen`, serta lihat referensi di `firmware/mqtt_contract_example.ino`.)*

## Deployment ke Vercel

Project ini menyertakan [`Dockerfile.vercel`](Dockerfile.vercel) dan [`docker/entrypoint.sh`](docker/entrypoint.sh) untuk deployment container Laravel 13 langsung di Vercel. Atur environment variables (`APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `IOT_DEVICE_TOKEN`, `IOT_COMMAND_TRANSPORT=http`, serta konfigurasi `DB_CONNECTION`/`DB_URL` jika memakai database cloud persisten) lalu deploy dari branch `main`.

## Aplikasi Android (PWA & APK Native via Capacitor)

Aplikasi ini sudah siap dipasang sebagai aplikasi Android dengan 2 cara:

1. **Install Instan di HP Android (PWA Standalone):**
   - Buka `https://smarthome-fawn.vercel.app` di Chrome Android, lalu ketuk tombol **Pasang** di Beranda (atau menu Chrome → **Tambahkan ke layar utama / Install app**).
   - Dilengkapi ikon adaptif PNG (`192×192`, `512×512`, `maskable`), halaman offline (`public/offline.html`), dan **App Shortcuts** (tekan lama ikon untuk langsung ke Lampu, Kontrol, atau Debug).
2. **Build File `.apk` / `.aab` Android Studio (Capacitor):**
   Konfigurasi sudah tersedia di `package.json` dan `capacitor.config.json`:
   ```bash
   npm install
   npm run android:add
   npm run android:open
   ```
   Lalu di Android Studio pilih **Build → Build Bundle(s) / APK(s) → Build APK(s)**.

## Pengujian

```bash
vendor/bin/phpunit
```

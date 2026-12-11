# SmartHome

Aplikasi web (dan Android) untuk memantau serta mengontrol rumah pintar berbasis **ESP32** dari jarak jauh. Dibuat dengan pendekatan *mobile-first* supaya nyaman dibuka lewat HP sehari-hari—baik untuk sekadar menyalakan lampu tanpa sensor, mengatur pintu dan pompa air, sampai mengecek error perangkat langsung dari menu Debug.

- **Web Live:** https://smarthome-fawn.vercel.app
- **Akun Demo:** `demo@smarthome.test` / `password`
- **Repository:** https://github.com/ejiu1705/smarthome

---

## Tentang Web Ini

SmartHome dibangun menggunakan **Laravel 13**, **Blade**, dan CSS/JS native tanpa framework frontend berat agar ringan saat dibuka di jaringan seluler maupun di-wrap ke Android. Komunikasi ke ESP32 memakai pola **hybrid (HTTP polling + MQTT)**, sehingga perangkat tetap bisa dikontrol lewat internet (misalnya saat web di-host di Vercel) tanpa wajib menginstal broker Mosquitto di komputer lokal.

### Ringkasan Teknis

| Bagian | Detail |
|---|---|
| Backend | PHP 8.3+ / Laravel 13 |
| Database | MySQL (lokal Laragon), PostgreSQL, atau SQLite |
| Frontend | Blade, CSS/JS native, GSAP, Lenis, Vanta.js, Rough Notation, Lottie |
| Hardware | ESP32 (Arduino IDE + `ArduinoJson`) |
| Mobile | PWA (`manifest.webmanifest` + `sw.js`) & Android APK via Capacitor |
| Deployment | Docker container di Vercel (`Dockerfile.vercel`) |

---

## Fitur yang Tersedia

### 1. Lampu Manual (Tanpa Sensor)
Tidak perlu pasang sensor apa pun untuk mulai memakai web ini. Di Beranda tersedia tombol cepat 1-tap untuk menyalakan/mematikan lampu, dan di menu **Kontrol → Lampu manual** pengguna bisa:
- Mengontrol 4 lampu bawaan (Ruang Tamu, Kamar, Teras, Taman) atau menyalakan/mematikan semua lampu sekaligus.
- Menambah atau menghapus lampu sendiri lengkap dengan pemilihan pin GPIO ESP32 yang aman (pin yang sudah dipakai otomatis ditandai supaya tidak bentrok).

### 2. Beranda & Pantauan Sensor Live
Halaman utama menampilkan ringkasan kondisi ESP32 secara otomatis setiap 5 detik tanpa perlu refresh halaman:
- Status koneksi (`Online`/`Offline`), skor kesehatan perangkat, kekuatan sinyal Wi-Fi (`dBm`), jumlah lampu aktif, dan waktu pembaruan terakhir.
- Pembacaan suhu & kelembapan udara (DHT22), kelembapan tanah, dan intensitas cahaya.
- Status pintu utama, pompa air, mode penyiraman, dan deteksi gerakan.
- Grafik tren suhu & kelembapan tanah selama 12 jam terakhir.

### 3. Kontrol Perangkat Jarak Jauh
Dari menu **Kontrol**, pengguna bisa membuka/mengunci pintu utama, menyalakan/mematikan pompa air, membunyikan buzzer peringatan, serta berpindah antara mode penyiraman **Otomatis** dan **Manual**. Semua perintah dicatat statusnya (`queued`, `published`, `acknowledged`, atau `failed`).

### 4. Otomasi Rumah
Di menu **Otomasi**, ambang batas kerja ESP32 bisa diubah langsung dari web dan otomatis disinkronkan ke perangkat:
- Ambang kelembapan tanah untuk penyiraman otomatis (`soil_threshold`).
- Timer kunci pintu otomatis setelah terbuka (`close_after_seconds`).
- Batas durasi maksimal pompa menyala demi keamanan (`max_runtime_seconds`).

### 5. Menu Debug & Pemulihan Error
Saat sensor bermasalah atau ESP32 mengalami lockout, halaman **Debug** membantu mencari penyebab dan memperbaikinya dari jarak jauh:
- Deteksi anomali otomatis dari data telemetri beserta saran penanganannya (dan otomatis berstatus *Selesai* begitu pembacaan normal kembali).
- Tombol **Pemulihan cepat** ke ESP32: *Ping & Sync*, *Safe Mode* (mematikan pompa & mengunci pintu), *Reset Lock Pompa*, *Reset Lockout Pintu*, *Re-init Sensor*, sampai *Restart ESP32*.
- **Simulator ESP32** bawaan untuk mengetes skenario normal maupun error langsung dari browser sebelum alat fisik terpasang.
- Filter log, penandaan log selesai/buka lagi, dan ekspor laporan diagnostik ke file JSON.

### 6. Riwayat Aktivitas & Profil
Menu **Aktivitas** menyimpan catatan perintah yang pernah dikirim beserta tombol **Kirim ulang** jika ada perintah yang gagal. Menu **Profil** menyediakan pengaturan nama, email, nomor HP, ganti foto profil, dan ubah password.

---

## Menjalankan di Lokal (Laragon / Windows)

Pastikan PHP 8.3+, Composer, dan MySQL sudah berjalan, lalu buat database kosong bernama `smarthome`.

```bash
composer install
copy .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database dan token perangkat di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smarthome
DB_USERNAME=root
DB_PASSWORD=

IOT_DEVICE_TOKEN=ganti-dengan-token-rahasia-anda
IOT_COMMAND_TRANSPORT=hybrid
```

Lalu jalankan migrasi, data awal, link storage, dan server lokal:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

Buka `http://127.0.0.1:8000` di browser dan masuk menggunakan akun demo (`demo@smarthome.test` / `password`).

---

## Menghubungkan ke ESP32 (Arduino IDE)

Ada tiga pilihan program di folder `firmware/`:

1. **[`firmware/esp32_test_1_lampu.ino`](firmware/esp32_test_1_lampu.ino)** — versi sederhana untuk uji coba awal 1 lampu saja (LED bawaan GPIO 2 atau relay 1 channel).
2. **[`firmware/esp32_test_1_pompa.ino`](firmware/esp32_test_1_pompa.ino)** — versi sederhana khusus uji coba 1 **dinamo pompa air** lewat modul relay/MOSFET di GPIO 26 (aman, non-strapping, dilengkapi safety timeout).
3. **[`firmware/esp32_smarthome_remote.ino`](firmware/esp32_smarthome_remote.ino)** — versi lengkap untuk semua lampu manual, sensor, pintu servo, pompa, buzzer, aturan otomasi, captive portal Wi-Fi, dan perintah recovery.

Langkah singkat di Arduino IDE (cukup pasang *ESP32 Board Package* dan library `ArduinoJson`):
1. Isi `WIFI_SSID` dan `WIFI_PASSWORD` (jaringan 2.4 GHz).
2. Isi `SERVER_BASE_URL` dengan alamat server lokal (`http://IP-PC-ANDA:8000`) atau URL produksi (`https://smarthome-fawn.vercel.app`).
3. Samakan `DEVICE_TOKEN` dengan nilai `IOT_DEVICE_TOKEN` di server (bisa disalin langsung dari bagian **Koneksi ESP32** di halaman Kontrol).
4. Upload ke ESP32 dan buka Serial Monitor di `115200 baud`.

### Ringkasan API Perangkat

Semua endpoint perangkat wajib menyertakan header `X-Device-Token`:

- `POST /api/v1/device/telemetry` — kirim data sensor sekaligus mengambil antrean perintah terbaru
- `GET /api/v1/device/commands` — tarik antrean perintah jarak jauh
- `POST /api/v1/device/ack` — kirim konfirmasi perintah berhasil/gagal dijalankan
- `POST /api/v1/device/log` — kirim catatan error/diagnostik ke halaman Debug
- `GET /api/v1/device/config` — sinkronisasi aturan otomasi dan status lampu saat ESP32 menyala

*(Jika ingin memakai MQTT lokal, file konfigurasi tersedia di `mosquitto/mosquitto.conf`, jalankan listener dengan `php artisan smarthome:mqtt-listen`, dan lihat contoh payload di `firmware/mqtt_contract_example.ino`.)*

---

## Unduh Aplikasi Android (APK & Play Store AAB)

Aplikasi Android siap pasang mendukung minimal **Android 8.0 (Oreo / API 26)** hingga **Android 15 (API 35)**.

| Versi | Jenis | Minimal Android | Ukuran | Link Download Langsung (GitHub) | Mirror MediaFire |
|---|---|---|---|---|---|
| **v2.2.0 (Terbaru)** | APK Siap Pasang di HP | Android 8.0+ | 3.05 MB | [Download SmartHome-v2.2.0-android8+.apk](https://github.com/ejiu1705/smarthome/raw/main/android/SmartHome-v2.2.0-android8+.apk) | *(Tempel link MediaFire Anda di sini)* |
| **v2.2.0 (Terbaru)** | AAB Google Play Store | Android 8.0+ | 2.90 MB | [Download SmartHome-v2.2.0-android8+.aab](https://github.com/ejiu1705/smarthome/raw/main/android/SmartHome-v2.2.0-android8+.aab) | *(Tempel link MediaFire Anda di sini)* |
| v2.1.0 | APK | Android 8.0+ | 3.05 MB | [Download SmartHome-v2.1.0-android8+.apk](https://github.com/ejiu1705/smarthome/raw/main/android/SmartHome-v2.1.0-android8+.apk) | *(Opsional)* |

> **Cara pasang APK di HP Android:** Klik link download di atas → buka file `.apk` yang terunduh → izinkan *Pasang aplikasi dari sumber tidak dikenal* jika diminta → klik **Pasang**.

### Opsi Lain: PWA & Build Sendiri (Capacitor + Android Studio)

1. **Langsung dari Chrome Android (PWA):**
   Buka https://smarthome-fawn.vercel.app di Chrome HP, lalu ketuk banner **Pasang** di Beranda atau pilih menu Chrome → **Tambahkan ke layar utama**.
2. **Build APK Sendiri (Capacitor + Android Studio):**
   Konfigurasi Capacitor sudah disiapkan di `capacitor.config.json` dan `package.json`:
   ```bash
   npm install
   npm run android:sync
   npm run android:open
   ```
   Di Android Studio, pastikan **Gradle JDK** memakai **JDK 21** (bukan JDK 25), lalu pilih **Build → Build Bundle(s) / APK(s) → Build APK(s)**.

---

## Menjalankan Pengujian

```bash
vendor/bin/phpunit
```

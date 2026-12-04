# SmartHome Control — Laravel 13 + PostgreSQL + MQTT

Aplikasi web mobile-first untuk memantau dan mengontrol satu ESP32 SmartHome (indoor + outdoor). UI menggunakan Blade dan CSS/JavaScript native, sehingga tidak memerlukan proses build frontend.

## Fitur yang tersedia

- Landing page publik, registrasi, login, logout, dan session authentication.
- Dashboard ringkas: konektivitas ESP32, suhu, kelembapan udara, kelembapan tanah, intensitas cahaya, status pintu, status pompa, dan deteksi orang.
- Bottom tab bar mobile-first (Beranda, Kontrol, Otomasi, Debug, Profil) dengan dukungan safe-area iOS.
- Kontrol pintu (buka/kunci), pompa (nyala/mati), serta mode penyiraman AUTO/MANUAL melalui MQTT.
- Aturan otomasi: penyiraman berdasarkan ambang kelembapan, penutupan pintu otomatis, dan safety timeout pompa.
- Profil: nama, email, nomor HP, foto profil, dan penggantian password.
- Debug center: log ESP32, level error, kode kesalahan, context, dan saran pemeriksaan berbasis aturan.
- Riwayat perintah kontrol dan status publikasi/ACK.
- MQTT subscriber untuk telemetry/status/log/ACK, penyimpanan ke PostgreSQL, serta HTTP fallback untuk telemetry.
- PWA manifest dan service worker untuk aset statis; halaman dashboard tetap memerlukan koneksi untuk data perangkat.

> Data awal yang ditambahkan seeder adalah DATA DEMO agar UI tidak kosong. Dashboard menandai data demo. Setelah ESP32 mengirim telemetry, record asli akan menggantikan record terbaru dan data live ditampilkan.

## Persyaratan

- PHP **8.3 atau lebih baru** (Laravel 13 memerlukan PHP 8.3+).
- Composer 2.
- PostgreSQL 14+ (direkomendasikan) dan ekstensi PHP `pdo_pgsql` aktif.
- Mosquitto MQTT broker.
- Laragon/Apache atau PHP built-in server.

## Instalasi lokal di Laragon (Windows)

1. Ekstrak folder project ke `C:\laragon\www\smarthome-webapp`.
2. Pastikan versi PHP Laragon yang aktif minimal 8.3. Aktifkan ekstensi `pdo_pgsql` dan `pgsql` di `php.ini`, lalu restart Laragon.
3. Buat database PostgreSQL bernama `smarthome` melalui pgAdmin atau `psql`:

   ```sql
   CREATE DATABASE smarthome;
   ```

4. Buka Terminal Laragon di folder project, kemudian jalankan:

   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

5. Sesuaikan `.env`:

   ```env
   APP_URL=http://smarthome.test
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=smarthome
   DB_USERNAME=postgres
   DB_PASSWORD=password_postgres_kamu
   MQTT_HOST=127.0.0.1
   MQTT_PORT=1883
   MQTT_USERNAME=
   MQTT_PASSWORD=
   IOT_DEVICE_TOKEN=ganti-dengan-token-random-panjang
   ```

6. Jalankan migrasi, seeder, dan link foto profil:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   php artisan optimize:clear
   ```

7. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`. Alternatif: buat virtual host Laragon dengan document root ke folder `public` project (bukan root project).

### Akun demo

- Email: `demo@smarthome.test`
- Password: `password`

Ganti password dan hapus data demo sebelum deployment atau pemakaian sungguhan.

## Menjalankan Mosquitto

Untuk tes lokal saja, file `mosquitto/mosquitto.conf` membuka listener `1883` tanpa autentikasi. Jalankan broker:

```bash
mosquitto -c mosquitto/mosquitto.conf -v
```

Jangan expose konfigurasi anonymous ini ke internet atau jaringan publik. Untuk deployment, aktifkan `allow_anonymous false`, buat file password Mosquitto, gunakan ACL topic, dan aktifkan TLS.

Di terminal Laragon lain, jalankan listener Laravel:

```bash
php artisan smarthome:mqtt-listen
```

Listener ini harus tetap berjalan agar telemetry, device logs, dan acknowledgement tersimpan di PostgreSQL. Pada deployment, jalankan sebagai service/process manager (misalnya Supervisor).

## Kontrak MQTT untuk firmware ESP32 tunggal

Prefix topic default: `smarthome/home`.

| Topic | Arah | Isi |
|---|---|---|
| `smarthome/home/telemetry` | ESP32 → Laravel | Semua data sensor dan status perangkat |
| `smarthome/home/status` | ESP32 → Laravel | Heartbeat / status koneksi dan status aktuator |
| `smarthome/home/log` | ESP32 → Laravel | Log debug/error dari firmware |
| `smarthome/home/cmd` | Laravel → ESP32 | Perintah kontrol dan konfigurasi otomasi |
| `smarthome/home/ack` | ESP32 → Laravel | Konfirmasi `request_id` diterima/ditolak |

### Contoh telemetry

```json
{
  "device_id": "esp32-main",
  "timestamp": "2026-11-27T14:00:00+07:00",
  "temperature_c": 28.4,
  "air_humidity_percent": 68.0,
  "soil_raw": 1850,
  "soil_percent": 46.0,
  "light_raw": 760,
  "light_percent": 61.0,
  "distance_cm": 48.2,
  "door_open": false,
  "motion_detected": true,
  "pump_on": false,
  "watering_mode": "AUTO",
  "wifi_rssi": -54,
  "errors": []
}
```

### Contoh command dari web

```json
{
  "device_id": "esp32-main",
  "request_id": "UUID",
  "device": "pump",
  "action": "on",
  "issued_at": "2026-11-27T14:00:00+07:00",
  "source": "web"
}
```

Firmware perlu subscribe `smarthome/home/cmd`, memvalidasi pasangan `device` + `action`, menjalankan aksi hardware, lalu publish acknowledgement:

```json
{
  "device_id": "esp32-main",
  "request_id": "UUID-dari-command",
  "accepted": true,
  "message": "Pump command applied"
}
```

ACK dikirim ke `smarthome/home/ack`. Jika ditolak, set `accepted: false` dan jelaskan alasan pada `message`. Jangan menyatakan perintah berhasil hanya dari sisi browser; UI/riwayat perlu menunggu ACK dan telemetry baru.

### Contoh log debugging

```json
{
  "device_id": "esp32-main",
  "level": "error",
  "module": "soil_sensor",
  "code": "SOIL_SENSOR_INVALID",
  "message": "Soil sensor reading out of range",
  "context": {"raw": 4095},
  "timestamp": "2026-11-27T14:00:00+07:00"
}
```

Gunakan level `debug`, `info`, `warning`, `error`, atau `critical`. Halaman Debug akan membuat saran pemeriksaan dari `code` yang diterima. Saran tersebut bersifat diagnostik, bukan pembetulan otomatis source code.

## HTTP fallback untuk telemetri

Jika modul MQTT firmware belum selesai, ESP32 dapat mengirim data ke:

- `POST /api/v1/device/telemetry`
- `POST /api/v1/device/log`

Header wajib:

```http
X-Device-Token: nilai-IOT_DEVICE_TOKEN-di-env
Content-Type: application/json
```

MQTT tetap direkomendasikan untuk kontrol dua arah dan streaming status.

## Contoh uji broker dengan mosquitto_pub

Setelah `php artisan smarthome:mqtt-listen` berjalan, kirim telemetry contoh:

```bash
mosquitto_pub -h 127.0.0.1 -p 1883 -t smarthome/home/telemetry -m '{"device_id":"esp32-main","temperature_c":29.1,"air_humidity_percent":65,"soil_raw":1900,"soil_percent":43,"light_raw":800,"light_percent":60,"door_open":false,"motion_detected":false,"pump_on":false,"watering_mode":"AUTO","wifi_rssi":-55}'
```

Lalu buka Dashboard. Nilai sensor terbaru akan muncul jika listener dan koneksi database aktif.

## Struktur direktori penting

```text
app/
  Console/Commands/ListenSmartHomeMqtt.php
  Http/Controllers/                 # dashboard, kontrol, profil, debug, API ingestion
  Http/Middleware/VerifyDeviceToken.php
  Models/                           # User, SensorReading, DeviceCommand, DeviceLog, AutomationRule
  Services/                         # MQTT, telemetry ingestion, diagnostics
bootstrap/app.php
config/                             # database, auth, mqtt service settings, etc.
database/migrations/
database/seeders/DatabaseSeeder.php
firmware/mqtt_contract_example.ino
mosquitto/mosquitto.conf
public/assets/app.css
public/assets/app.js
resources/views/
routes/web.php
routes/api.php
```

## Batas integrasi hardware yang perlu diketahui

File firmware indoor/outdoor yang tersedia sebelumnya masih dua sketch terpisah dan masih memakai HTTP status. Aplikasi ini disiapkan untuk **satu ESP32 terpadu** melalui kontrak MQTT di atas, tetapi firmware gabungan satu ESP32 harus diubah agar:

1. hanya ada satu `setup()` dan satu `loop()`;
2. satu koneksi Wi-Fi dan satu MQTT client;
3. semua pembacaan sensor masuk ke payload telemetry;
4. ESP32 subscribe topic command;
5. perintah pintu/pompa/mode di-ACK setelah validasi firmware;
6. log kesalahan dikirim ke topic log;
7. pin GPIO/expander MCP23017 disesuaikan dengan rangkaian akhir.

Aplikasi web ini belum mengubah file `.ckt` atau membuat firmware satu ESP32 final. Integrasi hardware perlu diuji di Cirkit dan perangkat nyata. Jangan mengaktifkan pompa tanpa suplai, relay, dan proteksi yang sesuai.

## Pemeriksaan sebelum penggunaan nyata

- Ganti token device, kredensial broker, password akun demo, dan konfigurasi broker.
- Gunakan MQTT auth + ACL + TLS.
- Pastikan aktuator default OFF saat boot / komunikasi terputus.
- Pintu wajib punya proteksi mekanik/manual override.
- Pompa harus punya sensor-validity check dan timeout di firmware (bukan hanya dari Laravel).
- Uji command replay/timeout dan acknowledgement.
- Jangan jadikan dashboard sebagai satu-satunya safety controller.

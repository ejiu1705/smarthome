@extends('layouts.app')
@section('title','Kontrol perangkat')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">REMOTE ESP32 CONTROL</div>
    <h1>Kontrol jarak jauh.</h1>
    <p>Kendalikan pintu, pompa, LED, buzzer, dan mode penyiraman ESP32 lewat Wi-Fi lokal maupun internet.</p>
  </div>
  <div class="heading-badges">
    <span class="status-pill {{ $online?'status-online':'status-offline' }}"><i></i>{{ $online?'ESP32 Online':'Menunggu ESP32' }}</span>
    <span class="status-pill status-online"><i></i>{{ strtoupper($transportMode) }} REMOTE</span>
  </div>
</div>

<div class="control-warning" style="{{ $online ? 'background:#edf7f1;border-color:#c6e4d2;color:#1d6340' : '' }}">
  <span>{{ $online ? '✓' : '⚡' }}</span>
  <div>
    <b>
      Mode Kontrol Jarak Jauh: {{ $brokerStatus['reachable'] ? 'MQTT + HTTP Hybrid Aktif' : 'HTTP Remote Queue Aktif (Tanpa Wajib Mosquitto)' }}
      @if($queuedCount > 0) · {{ $queuedCount }} perintah menunggu diambil ESP32 @endif
    </b>
    <small>
      {{ $health['wifi_rssi'] !== null ? 'Wi-Fi ESP32: '.$health['wifi_rssi'].' dBm ('.$health['wifi_label'].'). ' : '' }}
      Setiap tombol akan mengirim perintah via MQTT jika aktif, atau otomatis masuk antrean jarak jauh agar langsung diambil ESP32 pada polling HTTP berikutnya.
    </small>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-navy">⌂</div>
    <div><h2>Keamanan indoor</h2><p>Smart door &amp; sensor jarak</p></div>
    <span class="live-tag">INDOOR</span>
  </div>
  <div class="control-card">
    <div class="control-device">
      <div class="control-device-icon door-large">⌂</div>
      <div>
        <b>Pintu utama</b>
        <span id="deviceDoorState">{{ is_null($latest?->door_open) ? 'Belum diketahui' : ($latest->door_open ? 'Terbuka' : 'Terkunci') }}</span>
      </div>
    </div>
    <div class="control-buttons">
      <form method="POST" action="{{ route('devices.command') }}" data-confirm="Buka pintu utama dari jarak jauh?">
        @csrf<input type="hidden" name="device" value="door"><input type="hidden" name="action" value="open">
        <button class="button button-primary" type="submit">Buka pintu</button>
      </form>
      <form method="POST" action="{{ route('devices.command') }}">
        @csrf<input type="hidden" name="device" value="door"><input type="hidden" name="action" value="close">
        <button class="button button-soft" type="submit">Kunci pintu</button>
      </form>
    </div>
    <div class="control-meta">
      <span>Jarak terukur</span><b>{{ $latest?->distance_cm ? $latest->distance_cm.' cm' : '—' }}</b>
      <span>Deteksi orang</span><b>{{ $latest?->motion_detected?'Ada':'Tidak ada' }}</b>
      <span>Status lockout</span><b>{{ ($latest?->payload['door_lockout'] ?? false) ? 'Lockout aktif' : 'Normal' }}</b>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-green">♧</div>
    <div><h2>Smart garden</h2><p>Penyiraman &amp; kelembapan tanah</p></div>
    <span class="live-tag">OUTDOOR</span>
  </div>
  <div class="control-card">
    <div class="control-device">
      <div class="control-device-icon pump-large">♧</div>
      <div>
        <b>Pompa penyiraman</b>
        <span id="devicePumpState">{{ $latest?->pump_on?'Menyala':'Mati' }}</span>
      </div>
    </div>
    <div class="control-buttons">
      <form method="POST" action="{{ route('devices.command') }}" data-confirm="Nyalakan pompa dari jarak jauh? Pastikan jalur air dan pengaman perangkat siap.">
        @csrf<input type="hidden" name="device" value="pump"><input type="hidden" name="action" value="on">
        <button class="button button-primary" type="submit">Nyalakan pompa</button>
      </form>
      <form method="POST" action="{{ route('devices.command') }}">
        @csrf<input type="hidden" name="device" value="pump"><input type="hidden" name="action" value="off">
        <button class="button button-soft" type="submit">Matikan pompa</button>
      </form>
    </div>
    <div class="control-meta">
      <span>Kelembapan tanah</span><b>{{ $latest?->soil_percent !== null ? $latest->soil_percent.'%' : '—' }}</b>
      <span>Status sensor tanah</span><b>{{ $latest?->payload['soil_sensor'] ?? 'UNKNOWN' }}</b>
      <span>Pengaman pompa</span><b>{{ ($latest?->payload['watering_lockout'] ?? false)?'Lockout aktif':'Standby' }}</b>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-yellow">☼</div>
    <div><h2>Indikator &amp; alarm</h2><p>Kontrol lampu LED dan buzzer peringatan di ESP32</p></div>
    <span class="live-tag">UTILITY</span>
  </div>
  <div class="utility-control-grid">
    <div class="control-card">
      <div class="control-device">
        <div class="control-device-icon icon-yellow">☼</div>
        <div><b>Lampu LED Indikator</b><span>Kontrol lampu status indoor/outdoor</span></div>
      </div>
      <div class="control-buttons">
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="led"><input type="hidden" name="action" value="on"><button class="button button-primary" type="submit">Nyalakan</button></form>
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="led"><input type="hidden" name="action" value="off"><button class="button button-soft" type="submit">Matikan</button></form>
      </div>
    </div>
    <div class="control-card">
      <div class="control-device">
        <div class="control-device-icon icon-orange">♪</div>
        <div><b>Buzzer Peringatan</b><span>Bunyikan alarm pendek atau matikan buzzer</span></div>
      </div>
      <div class="control-buttons">
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="buzzer"><input type="hidden" name="action" value="beep"><button class="button button-dark" type="submit">Test Beep</button></form>
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="buzzer"><input type="hidden" name="action" value="off"><button class="button button-soft" type="submit">Matikan</button></form>
      </div>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-purple">◈</div>
    <div><h2>Mode sistem</h2><p>Pilih perilaku penyiraman</p></div>
  </div>
  <div class="mode-select-grid">
    <form method="POST" action="{{ route('devices.command') }}">
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="auto">
      <button class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='AUTO'?'selected':'' }}">
        <span>◷</span><b>Otomatis</b><small>ESP32 menentukan kapan menyiram berdasarkan ambang kelembapan.</small>
      </button>
    </form>
    <form method="POST" action="{{ route('devices.command') }}">
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="manual">
      <button class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='MANUAL'?'selected':'' }}">
        <span>⌁</span><b>Manual</b><small>Kontrol pompa secara penuh langsung dari aplikasi.</small>
      </button>
    </form>
  </div>
</div>

@if($recentCommands->isNotEmpty())
  <section class="panel-card" style="margin-top:22px">
    <div class="panel-heading">
      <div><h3>Status perintah terakhir</h3><p>Queued = menunggu ESP32 polling · Published = diambil/terkirim · Acknowledged = selesai dieksekusi ESP32.</p></div>
      <a class="subtle-link" href="{{ route('activity') }}">Lihat semua →</a>
    </div>
    @foreach($recentCommands as $cmd)
      <div class="recovery-history-row">
        <div>
          <b>{{ str_replace(['.','_'], [' · ', ' '], $cmd->action) }}</b>
          <small>{{ $cmd->created_at?->format('d M, H:i:s') }}@if($cmd->error_message) · {{ \Illuminate\Support\Str::limit($cmd->error_message, 80) }}@endif</small>
        </div>
        <span class="history-status status-{{ $cmd->status }}">{{ strtoupper($cmd->status) }}</span>
      </div>
    @endforeach
  </section>
@endif

<details class="debug-code-help">
  <summary><b>Panduan Connect Arduino IDE (ESP32 Kontrol Jarak Jauh via Wi-Fi / Internet)</b></summary>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 6px">
    <button type="button" class="button button-soft button-small" data-copy-text="{{ url('/api/v1/device') }}">Salin API Base URL</button>
    @if($deviceToken)<button type="button" class="button button-soft button-small" data-copy-text="{{ $deviceToken }}">Salin X-Device-Token</button>@endif
  </div>
  <pre>Sketch siap upload : firmware/esp32_smarthome_remote.ino
Server API Base    : {{ url('/api/v1/device') }}
Header Token       : X-Device-Token: {{ $deviceToken }}

Endpoint ESP32:
  1. POST {{ url('/api/v1/device/telemetry') }}  (kirim sensor + terima pending_commands sekaligus)
  2. GET  {{ url('/api/v1/device/commands') }}   (tarik antrean perintah jarak jauh)
  3. POST {{ url('/api/v1/device/ack') }}        (konfirmasi perintah selesai dieksekusi)
  4. POST {{ url('/api/v1/device/log') }}        (kirim log error ke menu Debug)
  5. GET  {{ url('/api/v1/device/config') }}     (sinkronisasi aturan otomasi saat boot)

Tips kontrol dari luar rumah (beda Wi-Fi / lewat HP):
  - Jalankan server: php artisan serve --host=0.0.0.0 --port=8000
  - Untuk jarak jauh via internet, buka tunnel publik (misal: ngrok http 8000)
    lalu masukkan URL HTTPS ngrok tersebut ke SERVER_BASE_URL di sketch ESP32.</pre>
</details>

<div class="safety-note">
  <span>盾</span>
  <div>
    <b>Perlindungan perangkat tetap diutamakan</b>
    <p>Firmware harus menolak perintah pompa ON ketika sensor tanah tidak valid atau safety lock aktif. Jangan mengandalkan validasi dari web saja.</p>
  </div>
</div>
@endsection

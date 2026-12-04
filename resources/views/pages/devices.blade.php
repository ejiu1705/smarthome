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
    <span class="status-pill {{ $online ? 'status-online' : 'status-offline' }}"><i></i>{{ $online ? 'ESP32 Online' : 'Menunggu ESP32' }}</span>
    <span class="status-pill status-online"><i></i>{{ strtoupper($transportMode) }} REMOTE</span>
  </div>
</div>

<div class="control-warning {{ $online ? 'control-warning-ok' : '' }}">
  <span><x-icon name="{{ $online ? 'check' : 'zap' }}" /></span>
  <div>
    <b>
      Mode Kontrol Jarak Jauh: {{ $brokerStatus['reachable'] ? 'MQTT + HTTP Hybrid Aktif' : 'HTTP Remote Queue Aktif (Tanpa Wajib Mosquitto)' }}
      @if($queuedCount > 0) · {{ $queuedCount }} perintah menunggu diambil ESP32 @endif
    </b>
    <small>
      {{ $health['wifi_rssi'] !== null ? 'Wi-Fi ESP32: '.$health['wifi_rssi'].' dBm ('.$health['wifi_label'].'). ' : '' }}
      Setiap tombol mengirim perintah via MQTT jika aktif, atau otomatis masuk antrean jarak jauh agar langsung diambil ESP32 pada polling HTTP berikutnya.
    </small>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-navy"><x-icon name="door" /></div>
    <div><h2>Keamanan indoor</h2><p>Smart door &amp; sensor jarak</p></div>
    <span class="live-tag">INDOOR</span>
  </div>
  <div class="control-card">
    <div class="control-device">
      <div class="control-device-icon door-large"><x-icon name="door" /></div>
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
      <span>Deteksi orang</span><b>{{ $latest?->motion_detected ? 'Ada' : 'Tidak ada' }}</b>
      <span>Status lockout</span><b>{{ ($latest?->payload['door_lockout'] ?? false) ? 'Lockout aktif' : 'Normal' }}</b>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-green"><x-icon name="sprout" /></div>
    <div><h2>Smart garden</h2><p>Penyiraman &amp; kelembapan tanah</p></div>
    <span class="live-tag">OUTDOOR</span>
  </div>
  <div class="control-card">
    <div class="control-device">
      <div class="control-device-icon pump-large"><x-icon name="sprout" /></div>
      <div>
        <b>Pompa penyiraman</b>
        <span id="devicePumpState">{{ $latest?->pump_on ? 'Menyala' : 'Mati' }}</span>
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
      <span>Pengaman pompa</span><b>{{ ($latest?->payload['watering_lockout'] ?? false) ? 'Lockout aktif' : 'Standby' }}</b>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-yellow"><x-icon name="bulb" /></div>
    <div><h2>Indikator &amp; alarm</h2><p>Kontrol lampu LED dan buzzer peringatan di ESP32</p></div>
    <span class="live-tag">UTILITY</span>
  </div>
  <div class="utility-control-grid">
    <div class="control-card">
      <div class="control-device">
        <div class="control-device-icon icon-yellow"><x-icon name="bulb" /></div>
        <div><b>Lampu LED Indikator</b><span>Kontrol lampu status indoor/outdoor (GPIO 2)</span></div>
      </div>
      <div class="control-buttons">
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="led"><input type="hidden" name="action" value="on"><button class="button button-primary" type="submit">Nyalakan</button></form>
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="led"><input type="hidden" name="action" value="off"><button class="button button-soft" type="submit">Matikan</button></form>
      </div>
    </div>
    <div class="control-card">
      <div class="control-device">
        <div class="control-device-icon icon-orange"><x-icon name="bell" /></div>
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
    <div class="section-icon icon-purple"><x-icon name="sliders" /></div>
    <div><h2>Mode sistem</h2><p>Pilih perilaku penyiraman otomatis atau manual</p></div>
  </div>
  <div class="mode-select-grid">
    <form method="POST" action="{{ route('devices.command') }}">
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="auto">
      <button class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='AUTO' ? 'selected' : '' }}">
        <span class="mode-choice-icon"><x-icon name="clock" /></span>
        <b>Otomatis</b>
        <small>ESP32 menentukan kapan menyiram berdasarkan ambang kelembapan tanah.</small>
      </button>
    </form>
    <form method="POST" action="{{ route('devices.command') }}">
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="manual">
      <button class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='MANUAL' ? 'selected' : '' }}">
        <span class="mode-choice-icon"><x-icon name="sliders" /></span>
        <b>Manual</b>
        <small>Kontrol pompa secara penuh langsung dari aplikasi web.</small>
      </button>
    </form>
  </div>
</div>

@if($recentCommands->isNotEmpty())
  <section class="panel-card section-spaced">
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
  <div class="copy-bar">
    <button type="button" class="button button-soft button-small" data-copy-text="{{ url('/api/v1/device') }}">Salin API Base URL</button>
    @if($deviceToken)<button type="button" class="button button-soft button-small" data-copy-text="{{ $deviceToken }}">Salin X-Device-Token</button>@endif
  </div>
  <pre>Sketch siap upload : firmware/esp32_smarthome_remote.ino
Server Base URL    : {{ url('/') }}
Header Token       : X-Device-Token: {{ $deviceToken }}

Endpoint ESP32:
  1. POST {{ url('/api/v1/device/telemetry') }}  (kirim sensor + terima pending_commands sekaligus)
  2. GET  {{ url('/api/v1/device/commands') }}   (tarik antrean perintah jarak jauh)
  3. POST {{ url('/api/v1/device/ack') }}        (konfirmasi perintah selesai dieksekusi)
  4. POST {{ url('/api/v1/device/log') }}        (kirim log error ke menu Debug)
  5. GET  {{ url('/api/v1/device/config') }}     (sinkronisasi aturan otomasi saat boot)</pre>
</details>

<div class="safety-note">
  <span><x-icon name="shield" /></span>
  <div>
    <b>Perlindungan perangkat tetap diutamakan</b>
    <p>Firmware harus menolak perintah pompa ON ketika sensor tanah tidak valid atau safety lock aktif. Jangan mengandalkan validasi dari web saja.</p>
  </div>
</div>
@endsection

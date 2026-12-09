@extends('layouts.app')
@section('title','Kontrol perangkat')
@section('content')
<div class="page-heading">
  <div>
    <h1>Kontrol.</h1>
  </div>
  <div class="heading-badges">
    <span class="status-pill {{ $online ? 'status-online' : 'status-offline' }}"><i></i>{{ $online ? 'ESP32 Online' : 'ESP32 Offline' }}</span>
    @if($queuedCount > 0)
      <span class="status-pill status-soft"><i></i>{{ $queuedCount }} antrean</span>
    @endif
  </div>
</div>

<div class="control-section" style="margin-top:0">
  <div class="control-section-head">
    <div class="section-icon icon-navy"><x-icon name="door" /></div>
    <h2>Pintu utama</h2>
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
      <form method="POST" action="{{ route('devices.command') }}" data-confirm="Buka pintu utama sekarang?">
        @csrf<input type="hidden" name="device" value="door"><input type="hidden" name="action" value="open">
        <button class="button button-primary" type="submit">Buka</button>
      </form>
      <form method="POST" action="{{ route('devices.command') }}">
        @csrf<input type="hidden" name="device" value="door"><input type="hidden" name="action" value="close">
        <button class="button button-soft" type="submit">Kunci</button>
      </form>
    </div>
    <div class="control-meta">
      <span>Jarak</span><b>{{ $latest?->distance_cm ? $latest->distance_cm.' cm' : '—' }}</b>
      <span>Gerakan</span><b>{{ $latest?->motion_detected ? 'Ada' : 'Tidak ada' }}</b>
      <span>Lockout</span><b>{{ ($latest?->payload['door_lockout'] ?? false) ? 'Aktif' : 'Normal' }}</b>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-green"><x-icon name="sprout" /></div>
    <h2>Pompa penyiraman</h2>
  </div>
  <div class="control-card">
    <div class="control-device">
      <div class="control-device-icon pump-large"><x-icon name="sprout" /></div>
      <div>
        <b>Pompa air</b>
        <span id="devicePumpState">{{ $latest?->pump_on ? 'Menyala' : 'Mati' }}</span>
      </div>
    </div>
    <div class="control-buttons">
      <form method="POST" action="{{ route('devices.command') }}" data-confirm="Nyalakan pompa air sekarang?">
        @csrf<input type="hidden" name="device" value="pump"><input type="hidden" name="action" value="on">
        <button class="button button-primary" type="submit">Nyalakan</button>
      </form>
      <form method="POST" action="{{ route('devices.command') }}">
        @csrf<input type="hidden" name="device" value="pump"><input type="hidden" name="action" value="off">
        <button class="button button-soft" type="submit">Matikan</button>
      </form>
    </div>
    <div class="control-meta">
      <span>Kelembapan tanah</span><b>{{ $latest?->soil_percent !== null ? $latest->soil_percent.'%' : '—' }}</b>
      <span>Sensor tanah</span><b>{{ $latest?->payload['soil_sensor'] ?? '—' }}</b>
      <span>Pengaman</span><b>{{ ($latest?->payload['watering_lockout'] ?? false) ? 'Lockout' : 'Standby' }}</b>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-yellow"><x-icon name="bulb" /></div>
    <h2>Lampu &amp; buzzer</h2>
  </div>
  <div class="utility-control-grid">
    <div class="control-card">
      <div class="control-device">
        <div class="control-device-icon icon-yellow"><x-icon name="bulb" /></div>
        <div><b>Lampu LED</b><span>GPIO 2</span></div>
      </div>
      <div class="control-buttons">
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="led"><input type="hidden" name="action" value="on"><button class="button button-primary" type="submit">Nyalakan</button></form>
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="led"><input type="hidden" name="action" value="off"><button class="button button-soft" type="submit">Matikan</button></form>
      </div>
    </div>
    <div class="control-card">
      <div class="control-device">
        <div class="control-device-icon icon-orange"><x-icon name="bell" /></div>
        <div><b>Buzzer</b><span>Alarm</span></div>
      </div>
      <div class="control-buttons">
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="buzzer"><input type="hidden" name="action" value="beep"><button class="button button-dark" type="submit">Beep</button></form>
        <form method="POST" action="{{ route('devices.command') }}">@csrf<input type="hidden" name="device" value="buzzer"><input type="hidden" name="action" value="off"><button class="button button-soft" type="submit">Matikan</button></form>
      </div>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-purple"><x-icon name="sliders" /></div>
    <h2>Mode penyiraman</h2>
  </div>
  <div class="mode-select-grid">
    <form method="POST" action="{{ route('devices.command') }}">
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="auto">
      <button class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='AUTO' ? 'selected' : '' }}">
        <span class="mode-choice-icon"><x-icon name="clock" /></span>
        <b>Otomatis</b>
        <small>Berjalan sesuai ambang tanah.</small>
      </button>
    </form>
    <form method="POST" action="{{ route('devices.command') }}">
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="manual">
      <button class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='MANUAL' ? 'selected' : '' }}">
        <span class="mode-choice-icon"><x-icon name="sliders" /></span>
        <b>Manual</b>
        <small>Kontrol pompa penuh dari web.</small>
      </button>
    </form>
  </div>
</div>

@if($recentCommands->isNotEmpty())
  <section class="panel-card section-spaced">
    <div class="panel-heading">
      <h3>Perintah terakhir</h3>
      <a class="subtle-link" href="{{ route('activity') }}">Semua</a>
    </div>
    @foreach($recentCommands as $cmd)
      <div class="recovery-history-row">
        <div>
          <b>{{ str_replace(['.','_'], [' · ', ' '], $cmd->action) }}</b>
          <small>{{ $cmd->created_at?->format('d M, H:i:s') }}</small>
        </div>
        <span class="history-status status-{{ $cmd->status }}">{{ strtoupper($cmd->status) }}</span>
      </div>
    @endforeach
  </section>
@endif

<details class="debug-code-help">
  <summary><b>Koneksi ESP32 (API &amp; Token)</b></summary>
  <div class="copy-bar">
    <button type="button" class="button button-soft button-small" data-copy-text="{{ url('/') }}">Salin Server URL</button>
    @if($deviceToken)<button type="button" class="button button-soft button-small" data-copy-text="{{ $deviceToken }}">Salin Device Token</button>@endif
  </div>
  <pre>SERVER_BASE_URL : {{ url('/') }}
X-Device-Token  : {{ $deviceToken }}
Firmware        : firmware/esp32_smarthome_remote.ino</pre>
</details>
@endsection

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

{{-- ==================== KONTROL LAMPU MANUAL (TANPA SENSOR) ==================== --}}
<section id="lampu" class="control-section" style="margin-top:0">
  <div class="control-section-head">
    <div class="section-icon icon-yellow"><x-icon name="bulb" /></div>
    <div style="flex:1">
      <h2>Lampu manual</h2>
    </div>
    <div class="lamp-master-actions">
      <form method="POST" action="{{ route('devices.lamps.all') }}" data-async-lamp="all">
        @csrf<input type="hidden" name="state" value="on">
        <button type="submit" class="button button-primary button-small">Nyalakan semua</button>
      </form>
      <form method="POST" action="{{ route('devices.lamps.all') }}" data-async-lamp="all">
        @csrf<input type="hidden" name="state" value="off">
        <button type="submit" class="button button-soft button-small">Matikan semua</button>
      </form>
    </div>
  </div>

  <div class="lamp-grid">
    @foreach($lamps as $lamp)
      <article class="lamp-card {{ $lamp->is_on ? 'lamp-on' : '' }}" data-lamp-card="{{ $lamp->lamp_key }}">
        <div class="lamp-card-top">
          <span class="lamp-bulb {{ $lamp->is_on ? 'is-lit' : '' }}"><x-icon name="bulb" /></span>
          <div class="lamp-title">
            <b>{{ $lamp->name }}</b>
            <span>{{ $lamp->room }} · GPIO {{ $lamp->gpio_pin }}</span>
          </div>
          <span class="lamp-pill {{ $lamp->is_on ? 'on' : 'off' }}">{{ $lamp->is_on ? 'ON' : 'OFF' }}</span>
        </div>

        <div class="lamp-card-actions">
          <form method="POST" action="{{ route('devices.lamps.toggle', $lamp) }}" style="flex:1" data-async-lamp="card">
            @csrf
            <input type="hidden" name="state" value="{{ $lamp->is_on ? 'off' : 'on' }}">
            <button type="submit" class="button {{ $lamp->is_on ? 'button-soft' : 'button-primary' }} button-small button-full">
              {{ $lamp->is_on ? 'Matikan' : 'Nyalakan' }}
            </button>
          </form>
          @if($lamps->count() > 1)
            <form method="POST" action="{{ route('devices.lamps.destroy', $lamp) }}" data-confirm="Hapus {{ $lamp->name }}?">
              @csrf
              @method('DELETE')
              <button type="submit" class="button button-outline-danger button-small" aria-label="Hapus {{ $lamp->name }}">×</button>
            </form>
          @endif
        </div>
      </article>
    @endforeach
  </div>

  <details class="add-lamp-box">
    <summary><b>+ Tambah lampu manual</b></summary>
    <form method="POST" action="{{ route('devices.lamps.store') }}" class="add-lamp-form">
      @csrf
      <label>
        Nama lampu
        <input type="text" name="name" placeholder="Lampu Dapur" required maxlength="100">
      </label>
      <label>
        Area
        <select name="room">
          <option value="Indoor">Indoor</option>
          <option value="Outdoor">Outdoor</option>
        </select>
      </label>
      @php
        $usedPins = $lamps->pluck('gpio_pin')->all();
        $safePins = [2, 4, 5, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 23, 25, 26, 27, 32, 33];
        $firstFreePin = collect($safePins)->first(fn ($p) => !in_array($p, $usedPins, true));
      @endphp
      <label>
        Pin GPIO ESP32
        <select name="gpio_pin">
          @foreach($safePins as $pin)
            @php $inUse = in_array($pin, $usedPins, true); @endphp
            <option value="{{ $pin }}" @disabled($inUse) @selected($pin === $firstFreePin)>
              GPIO {{ $pin }}{{ $inUse ? ' (terpakai)' : '' }}
            </option>
          @endforeach
        </select>
      </label>
      <button type="submit" class="button button-dark button-small">Tambah</button>
    </form>
  </details>
</section>

<div class="control-section">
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
      <form method="POST" action="{{ route('devices.command') }}" data-confirm="Buka pintu utama sekarang?" data-async-command>
        @csrf<input type="hidden" name="device" value="door"><input type="hidden" name="action" value="open">
        <button class="button button-primary" type="submit">Buka</button>
      </form>
      <form method="POST" action="{{ route('devices.command') }}" data-async-command>
        @csrf<input type="hidden" name="device" value="door"><input type="hidden" name="action" value="close">
        <button class="button button-soft" type="submit">Kunci</button>
      </form>
    </div>
    <div class="control-meta">
      <span>Jarak</span><b>{{ $latest?->distance_cm !== null ? $latest->distance_cm.' cm' : '—' }}</b>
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
      <form method="POST" action="{{ route('devices.command') }}" data-confirm="Nyalakan pompa air sekarang?" data-async-command>
        @csrf<input type="hidden" name="device" value="pump"><input type="hidden" name="action" value="on">
        <button class="button button-primary" type="submit">Nyalakan</button>
      </form>
      <form method="POST" action="{{ route('devices.command') }}" data-async-command>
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
    <div class="section-icon icon-orange"><x-icon name="bell" /></div>
    <h2>Alarm buzzer</h2>
  </div>
  <div class="control-card">
    <div class="control-device">
      <div class="control-device-icon icon-orange"><x-icon name="bell" /></div>
      <div><b>Buzzer</b><span>GPIO 27</span></div>
    </div>
    <div class="control-buttons">
      <form method="POST" action="{{ route('devices.command') }}" data-async-command>@csrf<input type="hidden" name="device" value="buzzer"><input type="hidden" name="action" value="beep"><button class="button button-dark" type="submit">Beep</button></form>
      <form method="POST" action="{{ route('devices.command') }}" data-async-command>@csrf<input type="hidden" name="device" value="buzzer"><input type="hidden" name="action" value="off"><button class="button button-soft" type="submit">Matikan</button></form>
    </div>
  </div>
</div>

<div class="control-section">
  <div class="control-section-head">
    <div class="section-icon icon-purple"><x-icon name="sliders" /></div>
    <h2>Mode penyiraman</h2>
  </div>
  <div class="mode-select-grid">
    <form method="POST" action="{{ route('devices.command') }}" data-async-command>
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="auto">
      <button type="submit" class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='AUTO' ? 'selected' : '' }}" aria-pressed="{{ strtoupper($latest?->watering_mode ?? 'AUTO')==='AUTO' ? 'true' : 'false' }}">
        <span class="mode-choice-icon"><x-icon name="clock" /></span>
        <b>Otomatis</b>
        <small>Berjalan sesuai ambang tanah.</small>
      </button>
    </form>
    <form method="POST" action="{{ route('devices.command') }}" data-async-command>
      @csrf<input type="hidden" name="device" value="watering_mode"><input type="hidden" name="action" value="manual">
      <button type="submit" class="mode-choice {{ strtoupper($latest?->watering_mode ?? 'AUTO')==='MANUAL' ? 'selected' : '' }}" aria-pressed="{{ strtoupper($latest?->watering_mode ?? 'AUTO')==='MANUAL' ? 'true' : 'false' }}">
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

<details class="debug-code-help" @if(session('new_device_token')) open @endif>
  <summary><b>Perangkat &amp; Token ESP32 ({{ $devices->count() }})</b></summary>

  @if(session('new_device_token'))
    <div class="token-once-box">
      <b>Token baru ({{ session('new_device_token.device_key') }}) — salin sekarang, hanya tampil sekali:</b>
      <code>{{ session('new_device_token.token') }}</code>
      <button type="button" class="button button-primary button-small" data-copy-text="{{ session('new_device_token.token') }}">Salin Token Baru</button>
    </div>
  @endif

  <div class="copy-bar">
    <button type="button" class="button button-soft button-small" data-copy-text="{{ url('/') }}">Salin Server URL</button>
  </div>

  @foreach($devices as $unit)
    <div class="device-unit-row">
      <div>
        <b>{{ $unit->name }}</b>
        <small translate="no">{{ $unit->device_key }} · Token: {{ $unit->token_preview ?: '—' }}@if($unit->last_seen_at) · Aktif {{ $unit->last_seen_at->diffForHumans() }}@endif</small>
      </div>
      <div class="device-unit-actions">
        <form method="POST" action="{{ route('devices.units.rotate', $unit) }}" data-confirm="Buat token baru untuk {{ $unit->name }}? Token lama tidak akan berlaku lagi.">
          @csrf
          <button type="submit" class="button button-soft button-small">Rotate token</button>
        </form>
        @if($devices->count() > 1)
          <form method="POST" action="{{ route('devices.units.destroy', $unit) }}" data-confirm="Hapus perangkat {{ $unit->name }}?">
            @csrf
            @method('DELETE')
            <button type="submit" class="button button-outline-danger button-small">Hapus</button>
          </form>
        @endif
      </div>
    </div>
  @endforeach

  <form method="POST" action="{{ route('devices.units.store') }}" class="add-unit-form">
    @csrf
    <input type="text" name="name" placeholder="Tambah ESP32 (mis. ESP32 Garasi)" required maxlength="100">
    <button type="submit" class="button button-dark button-small">+ Tambah ESP32</button>
  </form>

  <pre>SERVER_BASE_URL : {{ url('/') }}
DEVICE_ID       : {{ $primaryDevice->device_key }}
Firmware penuh  : firmware/esp32_smarthome_remote.ino
Firmware 1 lampu: firmware/esp32_test_1_lampu.ino</pre>
</details>
@endsection

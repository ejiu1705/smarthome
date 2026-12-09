@extends('layouts.app')
@section('title','Debug & Pemulihan Perangkat')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">DEVICE DIAGNOSTICS &amp; RECOVERY</div>
    <h1>Debug &amp; Pemulihan.</h1>
    <p>Pantau error ESP32, kirim perintah pemulihan cepat, jalankan simulasi, dan ekspor laporan diagnostik.</p>
  </div>
  <div class="heading-badges">
    <span class="status-pill {{ $online ? 'status-online' : 'status-offline' }}">
      <i></i>{{ $online ? 'ESP32 Online' : 'ESP32 Offline' }}
    </span>
    <span class="status-pill {{ $brokerStatus['reachable'] ? 'status-online' : 'status-soft' }}">
      <i></i>{{ $brokerStatus['reachable'] ? 'MQTT '.$brokerStatus['latency_ms'].'ms' : 'HTTP Remote Mode' }}
    </span>
  </div>
</div>

<div class="debug-intro">
  <div class="debug-terminal-icon"><x-icon name="code" /></div>
  <div style="flex:1">
    <b>Diagnostic &amp; Recovery Center · Kesehatan {{ $health['score'] }}% ({{ $health['label'] }})</b>
    <p>Transport: <code>{{ strtoupper(config('services.device.transport', 'hybrid')) }}</code> · Broker MQTT: <code>{{ $brokerStatus['host'] }}:{{ $brokerStatus['port'] }}</code> ({{ $brokerStatus['reachable'] ? 'Terhubung' : 'Offline — pakai antrean HTTP' }}) · Wi-Fi ESP32: {{ $health['wifi_rssi'] !== null ? $health['wifi_rssi'].' dBm ('.$health['wifi_label'].')' : 'Belum tersedia' }}.</p>
  </div>
  <a href="{{ route('debug.export') }}" class="button button-soft button-small">Ekspor JSON</a>
</div>

<div class="debug-stats debug-stats-4">
  <div><b class="danger-text">{{ $counts['error'] }}</b><span>Error aktif</span></div>
  <div><b class="warning-text">{{ $counts['warning'] }}</b><span>Warning aktif</span></div>
  <div><b>{{ $counts['info'] }}</b><span>Info &amp; debug</span></div>
  <div><b class="success-text">{{ $counts['resolved'] }}</b><span>Selesai</span></div>
</div>

<section class="panel-card recovery-panel">
  <div class="panel-heading">
    <div>
      <h3>Aksi Pemulihan Cepat ESP32</h3>
      <p>Perintah dikirim via MQTT atau otomatis antre melalui HTTP Remote untuk ESP32.</p>
    </div>
    <span class="debug-chip">QUICK RECOVERY</span>
  </div>

  <div class="recovery-grid">
    @foreach($globalActions as $act)
      <form method="POST" action="{{ route('debug.recover') }}"
        @if($act['confirm']) data-confirm="{{ $act['confirm'] }}" @endif>
        @csrf
        <input type="hidden" name="action" value="{{ $act['action'] }}">
        @if($act['target'])<input type="hidden" name="target" value="{{ $act['target'] }}">@endif
        <button type="submit" class="recovery-btn recovery-{{ $act['tone'] }}">
          <b>{{ $act['label'] }}</b>
          <small>{{ $act['hint'] }}</small>
        </button>
      </form>
    @endforeach
  </div>

  @if($recentRecoveryCommands->isNotEmpty())
    <div class="recovery-history">
      <div class="recovery-history-title">Status perintah pemulihan terakhir</div>
      @foreach($recentRecoveryCommands as $cmd)
        <div class="recovery-history-row">
          <div>
            <b>{{ str_replace('system.', '', $cmd->action) }}@if($cmd->value) ({{ $cmd->value }})@endif</b>
            <small>{{ $cmd->created_at?->format('d M, H:i:s') }}@if($cmd->error_message) · {{ \Illuminate\Support\Str::limit($cmd->error_message, 90) }}@endif</small>
          </div>
          <span class="history-status status-{{ $cmd->status }}">{{ strtoupper($cmd->status) }}</span>
        </div>
      @endforeach
    </div>
  @endif
</section>

<details class="simulator-box">
  <summary>
    <span class="sim-summary-line"><x-icon name="zap" /> <b>Simulator Uji Coba ESP32</b> — uji deteksi anomali, auto-heal &amp; grafik langsung tanpa perangkat fisik</span>
  </summary>
  <div class="simulator-grid">
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="normal_telemetry"><button type="submit" class="recovery-btn recovery-primary"><b>Telemetri Normal (Auto-Heal)</b><small>ESP32 jadi Online, grafik terisi, anomali pulih otomatis selesai</small></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="soil_error"><button type="submit" class="recovery-btn recovery-danger"><b>Simulasi Error Sensor Tanah</b><small>Memicu SOIL_SENSOR_INVALID (ADC 4095)</small></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="pump_timeout"><button type="submit" class="recovery-btn recovery-soft"><b>Simulasi Timeout Pompa</b><small>Memicu PUMP_MAX_RUNTIME &amp; safety lock aktif</small></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="dht_error"><button type="submit" class="recovery-btn recovery-soft"><b>Simulasi Error DHT22</b><small>Memicu DHT_READ_FAILED (suhu &amp; kelembapan null)</small></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="door_lockout"><button type="submit" class="recovery-btn recovery-soft"><b>Simulasi Lockout Pintu</b><small>Memicu DOOR_LOCKOUT akibat salah PIN berulang</small></button></form>
  </div>
</details>

<div class="filter-bar-wrap">
  <form method="GET" action="{{ route('debug') }}" class="filter-bar">
    <div class="search-field">
      <span class="search-icon"><x-icon name="search" /></span>
      <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode, modul, atau pesan error">
    </div>
    <select name="level" aria-label="Filter level">
      <option value="">Semua level</option>
      @foreach(['error','critical','warning','info','debug'] as $level)
        <option value="{{ $level }}" @selected(request('level')===$level)>{{ ucfirst($level) }}</option>
      @endforeach
    </select>
    <select name="status" aria-label="Filter status">
      <option value="">Semua status</option>
      <option value="open" @selected(request('status')==='open')>Belum selesai</option>
      <option value="resolved" @selected(request('status')==='resolved')>Sudah selesai</option>
    </select>
    <button class="button button-dark button-small">Filter</button>
  </form>

  @if($counts['resolved'] > 0)
    <form method="POST" action="{{ route('debug.logs.clear-resolved') }}" data-confirm="Hapus semua log yang sudah ditandai selesai?">
      @csrf
      @method('DELETE')
      <button type="submit" class="button button-outline-danger button-small">Bersihkan {{ $counts['resolved'] }} selesai</button>
    </form>
  @endif
</div>

<div class="diagnostic-list">
  @forelse($logs as $log)
    @php $recovery = $diagnostics->recoveryAction($log->code, $log->message, $log->level); @endphp
    <article class="diagnostic-card {{ $log->isResolved() ? 'diagnostic-resolved' : '' }}">
      <div class="diagnostic-top">
        <div>
          <span class="log-level level-{{ $log->level }}"></span>
          <span class="diagnostic-module">{{ $log->module ?: 'system' }}</span>
          <span class="diagnostic-code" translate="no">{{ $log->code }}</span>
          @if($log->isResolved())
            <span class="log-state-badge state-resolved">SELESAI</span>
          @else
            <span class="log-state-badge state-open">AKTIF</span>
          @endif
        </div>
        <time>{{ $log->occurred_at?->format('d M Y, H:i:s') }}</time>
      </div>

      <h3>{{ $log->message }}</h3>

      <div class="suggestion-box">
        <span><x-icon name="info" /></span>
        <div>
          <b>Saran pemeriksaan</b>
          <p>{{ $log->suggestion ?: $diagnostics->suggestion($log->code, $log->message) }}</p>
        </div>
      </div>

      @if($log->isResolved())
        <div class="resolved-meta">
          Ditandai selesai {{ $log->resolved_at?->format('d M Y, H:i') }}@if($log->resolver) oleh {{ $log->resolver->name }}@endif
          @if($log->resolution_note) — {{ $log->resolution_note }}@endif
        </div>
      @endif

      <div class="diagnostic-actions">
        @if(!$log->isResolved() && $recovery)
          <form method="POST" action="{{ route('debug.recover') }}">
            @csrf
            <input type="hidden" name="action" value="{{ $recovery['action'] }}">
            @if($recovery['target'])<input type="hidden" name="target" value="{{ $recovery['target'] }}">@endif
            <input type="hidden" name="log_id" value="{{ $log->id }}">
            <button type="submit" class="button {{ $recovery['danger'] ? 'button-dark' : 'button-primary' }} button-small" title="{{ $recovery['description'] }}">
              {{ $recovery['label'] }}
            </button>
          </form>
        @endif

        @if(!$log->isResolved())
          <form method="POST" action="{{ route('debug.logs.resolve', $log) }}" class="resolve-inline-form">
            @csrf
            @method('PATCH')
            <input type="text" name="resolution_note" placeholder="Catatan perbaikan (opsional)" maxlength="255" class="resolve-note-input">
            <button type="submit" class="button button-soft button-small">Tandai Selesai</button>
          </form>
        @else
          <form method="POST" action="{{ route('debug.logs.resolve', $log) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="reopen" value="1">
            <button type="submit" class="button button-soft button-small">Buka Kembali</button>
          </form>
        @endif
      </div>

      @if($log->context)
        <details class="log-context">
          <summary>Lihat context payload</summary>
          <pre>{{ json_encode($log->context, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
        </details>
      @endif
    </article>
  @empty
    <div class="empty-state">
      <div class="empty-icon"><x-icon name="check" /></div>
      <h3>Tidak ada log yang cocok</h3>
      <p>Ketika ESP32 mengirim log ke topik MQTT <code>{{ $mqttConfig['log_topic'] ?? 'smarthome/home/log' }}</code>, endpoint HTTP, atau melalui Simulator di atas, log akan tampil di sini.</p>
    </div>
  @endforelse
</div>

<div class="pagination-wrap">{{ $logs->links() }}</div>

<details class="debug-code-help">
  <summary><b>Panduan koneksi ESP32 (MQTT, Recovery &amp; HTTP Remote)</b></summary>
  <pre>Server API  : {{ url('/api/v1/device') }}
HTTP Log    : POST {{ url('/api/v1/device/log') }} (Header: X-Device-Token)
HTTP Cmds   : GET  {{ url('/api/v1/device/commands') }}
HTTP ACK    : POST {{ url('/api/v1/device/ack') }}
MQTT Broker : {{ $mqttConfig['host'] ?? '127.0.0.1' }}:{{ $mqttConfig['port'] ?? 1883 }}

Contoh payload log dari ESP32:
{
  "device_id": "esp32-main",
  "level": "error",
  "module": "soil_sensor",
  "code": "SOIL_SENSOR_INVALID",
  "message": "Soil sensor reading out of range",
  "context": { "raw": 4095 }
}

Contoh perintah recovery yang dikirim halaman ini:
{
  "device_id": "esp32-main",
  "request_id": "UUID",
  "device": "system",
  "action": "reset_pump_lock | reset_door_lockout | reinit_sensor | safe_mode | ping_status | restart",
  "target": "all | dht | soil | ultrasonic | servo | pump | door",
  "source": "web-debug"
}</pre>
</details>
@endsection

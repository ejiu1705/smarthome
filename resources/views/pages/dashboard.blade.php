@extends('layouts.app')
@section('title','Beranda')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">RUANG KENDALI</div>
    <h1>Selamat datang, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
    <p>Inilah kondisi rumah pintar Anda secara real-time.</p>
  </div>
  <div class="date-chip"><span class="date-dot"></span>{{ now()->translatedFormat('D, d M Y') }}</div>
</div>

<section class="overview-card">
  <div class="overview-top">
    <div>
      <span class="overview-label">STATUS PERANGKAT UTAMA</span>
      <div class="overview-title">ESP32 SmartHome</div>
      <div class="overview-sub">Satu pengendali · Indoor &amp; outdoor</div>
    </div>
    <span id="connectionBadge" class="status-pill {{ $online ? 'status-online':'status-offline' }}">
      <i></i><span>{{ $online ? 'Online':'Menunggu koneksi' }}</span>
    </span>
  </div>
  <div class="overview-bottom">
    <div class="overview-metric">
      <span>Kesehatan sistem</span>
      <b id="healthScore">{{ $health['score'] }}% · {{ $health['label'] }}</b>
    </div>
    <div class="overview-metric">
      <span>Sinyal Wi-Fi</span>
      <b id="wifiSignal">{{ $health['wifi_rssi'] !== null ? $health['wifi_rssi'].' dBm · '.$health['wifi_label'] : 'Belum ada data' }}</b>
    </div>
    <div class="overview-metric">
      <span>Terakhir diperbarui</span>
      <b id="lastSeen">{{ $latest?->recorded_at?->diffForHumans() ?? 'Belum ada data' }}</b>
    </div>
    <div class="overview-metric">
      <span>Perintah hari ini</span>
      <b>{{ $commandCount }}</b>
    </div>
    <a class="overview-link" href="{{ route('activity') }}">Lihat aktivitas <span>↗</span></a>
  </div>
</section>

<a id="activeErrorBanner" href="{{ route('debug', ['status' => 'open']) }}" class="alert-banner" style="{{ $openErrorCount > 0 ? '' : 'display:none' }}">
  <span><x-icon name="alert" /></span>
  <div>
    <b id="activeErrorTitle">{{ $openErrorCount }} error perangkat aktif perlu ditangani</b>
    <small>Buka Debug &amp; Pemulihan untuk melihat saran pemeriksaan atau kirim perintah perbaikan ke ESP32.</small>
  </div>
  <i>→</i>
</a>

@if(((($latest?->payload ?? [])['demo'] ?? false)))
  <div class="demo-banner">
    <span><x-icon name="info" /></span>
    <div>
      <b>Mode pratinjau aktif</b>
      <small>Angka sensor di bawah adalah data contoh. Data real akan tampil otomatis setelah ESP32 mengirim telemetri atau simulasi dijalankan di menu Debug.</small>
    </div>
  </div>
@endif

<div class="section-title-row">
  <div><h2>Monitoring lingkungan</h2><p>Data sensor terbaru dari area rumah.</p></div>
  <span class="updated-label">LIVE DATA</span>
</div>

<div class="sensor-grid" id="sensorGrid">
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-orange"><x-icon name="thermometer" /></span><span class="sensor-caption">UDARA</span></div>
    <div class="sensor-number"><span id="temperatureValue">{{ $latest?->temperature_c ?? '--' }}</span><small>°C</small></div>
    <div class="sensor-name">Suhu ruangan</div>
    <div class="sensor-foot">DHT22 · <span id="dhtStatus">{{ ($latest?->payload['dht_sensor'] ?? 'UNKNOWN') }}</span></div>
  </div>
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-blue"><x-icon name="droplet" /></span><span class="sensor-caption">UDARA</span></div>
    <div class="sensor-number"><span id="humidityValue">{{ $latest?->air_humidity ?? '--' }}</span><small>%</small></div>
    <div class="sensor-name">Kelembapan udara</div>
    <div class="sensor-foot">Kelembapan relatif</div>
  </div>
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-green"><x-icon name="sprout" /></span><span class="sensor-caption">TANAMAN</span></div>
    <div class="sensor-number"><span id="soilValue">{{ $latest?->soil_percent ?? '--' }}</span><small>%</small></div>
    <div class="sensor-name">Kelembapan tanah</div>
    <div class="sensor-foot">ADC: <span id="soilRaw">{{ $latest?->soil_raw ?? '--' }}</span> · <span id="soilStatus">{{ $latest?->payload['soil_sensor'] ?? 'UNKNOWN' }}</span></div>
  </div>
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-yellow"><x-icon name="sun" /></span><span class="sensor-caption">CAHAYA</span></div>
    <div class="sensor-number"><span id="lightValue">{{ $latest?->light_percent ?? '--' }}</span><small>%</small></div>
    <div class="sensor-name">Intensitas cahaya</div>
    <div class="sensor-foot">ADC: <span id="lightRaw">{{ $latest?->light_raw ?? '--' }}</span></div>
  </div>
</div>

<div class="section-title-row section-spaced">
  <div><h2>Perangkat rumah</h2><p>Status aktuator yang terhubung ke ESP32.</p></div>
  <a class="subtle-link" href="{{ route('devices') }}">Semua perangkat <span>→</span></a>
</div>

<div class="device-summary-grid">
  <div class="device-summary">
    <div class="device-summary-icon door-icon"><x-icon name="door" /></div>
    <div class="device-summary-main"><b>Pintu utama</b><span id="doorState">{{ is_null($latest?->door_open) ? '—' : ($latest->door_open ? 'Terbuka' : 'Terkunci') }}</span></div>
    <span id="doorDot" class="device-state-dot {{ $online ? 'state-ok' : 'state-muted' }}"></span>
  </div>
  <div class="device-summary">
    <div class="device-summary-icon pump-icon"><x-icon name="sprout" /></div>
    <div class="device-summary-main"><b>Pompa air</b><span id="pumpState">{{ $latest?->pump_on ? 'Menyala' : 'Mati' }}</span></div>
    <span id="pumpDot" class="device-state-dot {{ $latest?->pump_on ? 'state-active' : 'state-muted' }}"></span>
  </div>
  <div class="device-summary">
    <div class="device-summary-icon mode-icon"><x-icon name="sliders" /></div>
    <div class="device-summary-main"><b>Mode penyiraman</b><span id="wateringMode">{{ $latest?->watering_mode ?? 'AUTO' }}</span></div>
    <span class="device-state-dot state-ok"></span>
  </div>
  <div class="device-summary">
    <div class="device-summary-icon motion-icon"><x-icon name="radar" /></div>
    <div class="device-summary-main"><b>Deteksi orang</b><span id="motionState">{{ $latest?->motion_detected ? 'Terdeteksi' : 'Tidak ada' }}</span></div>
    <span id="motionDot" class="device-state-dot {{ $latest?->motion_detected ? 'state-active' : 'state-muted' }}"></span>
  </div>
</div>

<section class="trend-card">
  <div class="panel-heading">
    <div><h3>Tren 12 jam terakhir</h3><p>Perubahan suhu ruangan dan kelembapan tanah secara langsung.</p></div>
    <span class="trend-key"><i class="temp-key"></i>Suhu <i class="soil-key"></i>Tanah</span>
  </div>
  <div class="trend-chart">
    <svg id="sensorTrend" viewBox="0 0 640 150" preserveAspectRatio="none" role="img" aria-label="Grafik tren sensor">
      <defs>
        <linearGradient id="tempGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#dc9a5d" stop-opacity="0.22"/>
          <stop offset="100%" stop-color="#dc9a5d" stop-opacity="0"/>
        </linearGradient>
        <linearGradient id="soilGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#4b9b70" stop-opacity="0.2"/>
          <stop offset="100%" stop-color="#4b9b70" stop-opacity="0"/>
        </linearGradient>
      </defs>
      <line x1="0" y1="25" x2="640" y2="25"/>
      <line x1="0" y1="75" x2="640" y2="75"/>
      <line x1="0" y1="125" x2="640" y2="125"/>
      <polygon id="tempTrendArea" points="" fill="url(#tempGrad)"/>
      <polygon id="soilTrendArea" points="" fill="url(#soilGrad)"/>
      <polyline id="tempTrendLine" points=""/>
      <polyline id="soilTrendLine" points=""/>
      <g id="trendDots"></g>
    </svg>
  </div>
  <div class="trend-foot">
    <span id="trendTimeRange">12 jam terakhir</span>
    <span id="trendPointCount">{{ $readings->count() }} titik data tersimpan</span>
  </div>
</section>

<div class="dashboard-lower">
  <section class="panel-card">
    <div class="panel-heading">
      <div><h3>Aktivitas &amp; anomali aktif</h3><p>Catatan diagnostik yang belum diselesaikan.</p></div>
      <a class="subtle-link" href="{{ route('debug') }}">Semua log →</a>
    </div>
    @forelse($recentLogs as $log)
      <div class="log-row">
        <span class="log-level level-{{ $log->level }}"></span>
        <div><b>{{ $log->code }}</b><p>{{ $log->message }}</p></div>
        <time>{{ $log->occurred_at?->diffForHumans() }}</time>
      </div>
    @empty
      <div class="empty-inline">
        <span><x-icon name="check" /></span>
        <div><b>Semua sistem berjalan normal</b><p>Tidak ada error aktif dari ESP32 saat ini.</p></div>
      </div>
    @endforelse
  </section>

  <section class="quick-panel">
    <div class="panel-heading"><div><h3>Akses cepat</h3><p>Kelola rumah dalam satu sentuhan.</p></div></div>
    <a class="quick-action" href="{{ route('devices') }}">
      <span class="quick-action-icon"><x-icon name="sliders" /></span>
      <span><b>Kontrol perangkat</b><small>Pintu, pompa, LED, dan buzzer</small></span>
      <i>→</i>
    </a>
    <a class="quick-action" href="{{ route('automation') }}">
      <span class="quick-action-icon"><x-icon name="clock" /></span>
      <span><b>Atur otomasi</b><small>Ambang tanah, timer pintu &amp; safety pompa</small></span>
      <i>→</i>
    </a>
    <a class="quick-action" href="{{ route('debug') }}">
      <span class="quick-action-icon"><x-icon name="code" /></span>
      <span><b>Debug &amp; Pemulihan</b><small>Diagnostik, Quick Recovery, dan Simulator</small></span>
      <i>→</i>
    </a>
  </section>
</div>
@endsection
@push('scripts')<script>window.smartHomeDashboardUrl=@json(route('dashboard.data')); window.smartHomeTrendData=@json($trend);</script>@endpush

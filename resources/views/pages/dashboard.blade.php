@extends('layouts.app')
@section('title','Beranda')
@section('content')
<div class="page-heading">
  <div>
    <h1>Halo, <span data-rough="underline" data-rough-color="#25865d">{{ explode(' ', auth()->user()->name)[0] }}</span>.</h1>
  </div>
  <div class="date-chip"><span class="date-dot"></span>{{ now()->timezone(config('app.display_timezone', 'Asia/Jakarta'))->translatedFormat('D, d M Y') }}</div>
</div>

<section class="overview-card vanta-surface" data-vanta="net">
  <div class="overview-top">
    <div class="overview-title-row">
      <x-brand-mark variant="emblem" />
      <div class="overview-title">{{ $primaryDevice->name }}</div>
      <span class="lottie-slot lottie-sm" data-lottie-src="{{ asset('assets/lottie/iot-pulse.json') }}?v=12" aria-hidden="true"></span>
    </div>
    <span id="connectionBadge" class="status-pill {{ $online ? 'status-online':'status-offline' }}">
      <i></i><span>{{ $online ? 'Online':'Offline' }}</span>
    </span>
  </div>
  <div class="overview-bottom">
    <div class="overview-metric">
      <span>Kesehatan</span>
      <b id="healthScore">{{ $health['score'] }}% · {{ $health['label'] }}</b>
    </div>
    <div class="overview-metric">
      <span>Wi-Fi</span>
      <b id="wifiSignal">{{ $health['wifi_rssi'] !== null ? $health['wifi_rssi'].' dBm' : '—' }}</b>
    </div>
    <div class="overview-metric">
      <span>Lampu aktif</span>
      <b id="lampsSummary">{{ $lampsOnCount }} / {{ $lampsTotal }}</b>
    </div>
    <div class="overview-metric">
      <span>Pembaruan</span>
      <b id="lastSeen">{{ $latest?->recorded_at?->diffForHumans() ?? '—' }}</b>
    </div>
    <a class="overview-link" href="{{ route('activity') }}">Riwayat</a>
  </div>
</section>

<a id="activeErrorBanner" href="{{ route('debug', ['status' => 'open']) }}" class="alert-banner" style="{{ $openErrorCount > 0 ? '' : 'display:none' }}">
  <span><x-icon name="alert" /></span>
  <div>
    <b id="activeErrorTitle">{{ $openErrorCount }} error aktif — buka Debug</b>
  </div>
</a>

@if(((($latest?->payload ?? [])['demo'] ?? false)))
  <div class="demo-banner">
    <span><x-icon name="info" /></span>
    <div>
      <b>Data pratinjau</b>
      <small>Otomatis berganti saat ESP32 mengirim telemetri.</small>
    </div>
  </div>
@endif

<div id="installAppBanner" class="install-banner" style="display:none">
  <span><x-icon name="zap" /></span>
  <div>
    <b>Pasang SmartHome di Android</b>
  </div>
  <button id="installAppBtn" type="button" class="button button-primary button-small">Pasang</button>
</div>

<div class="section-title-row">
  <h2>Lampu manual</h2>
  <a class="subtle-link" href="{{ route('devices') }}#lampu">Kelola</a>
</div>

<div class="quick-lamp-strip">
  @foreach($lamps as $lamp)
    <form method="POST" action="{{ route('devices.lamps.toggle', $lamp) }}" data-async-lamp="chip">
      @csrf
      <input type="hidden" name="state" value="{{ $lamp->is_on ? 'off' : 'on' }}">
      <button type="submit" class="quick-lamp-chip {{ $lamp->is_on ? 'is-on' : '' }}" data-lamp-key="{{ $lamp->lamp_key }}">
        <span class="lamp-dot"></span>
        <b>{{ $lamp->name }}</b>
        <small>{{ $lamp->is_on ? 'ON' : 'OFF' }}</small>
      </button>
    </form>
  @endforeach
</div>

<div class="section-title-row section-spaced">
  <h2>Lingkungan</h2>
</div>

<div class="sensor-grid" id="sensorGrid" aria-live="polite">
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-orange"><x-icon name="thermometer" /></span></div>
    <div class="sensor-number"><span id="temperatureValue">{{ $latest?->temperature_c ?? '--' }}</span><small>°C</small></div>
    <div class="sensor-name">Suhu</div>
    <div class="sensor-foot"><span id="dhtStatus">{{ ($latest?->payload['dht_sensor'] ?? '—') }}</span></div>
  </div>
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-blue"><x-icon name="droplet" /></span></div>
    <div class="sensor-number"><span id="humidityValue">{{ $latest?->air_humidity ?? '--' }}</span><small>%</small></div>
    <div class="sensor-name">Kelembapan udara</div>
    <div class="sensor-foot">DHT22</div>
  </div>
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-green"><x-icon name="sprout" /></span></div>
    <div class="sensor-number"><span id="soilValue">{{ $latest?->soil_percent ?? '--' }}</span><small>%</small></div>
    <div class="sensor-name">Kelembapan tanah</div>
    <div class="sensor-foot">ADC <span id="soilRaw">{{ $latest?->soil_raw ?? '--' }}</span> · <span id="soilStatus">{{ $latest?->payload['soil_sensor'] ?? '—' }}</span></div>
  </div>
  <div class="sensor-card">
    <div class="sensor-top"><span class="sensor-icon icon-yellow"><x-icon name="sun" /></span></div>
    <div class="sensor-number"><span id="lightValue">{{ $latest?->light_percent ?? '--' }}</span><small>%</small></div>
    <div class="sensor-name">Cahaya</div>
    <div class="sensor-foot">ADC <span id="lightRaw">{{ $latest?->light_raw ?? '--' }}</span></div>
  </div>
</div>

<div class="section-title-row section-spaced">
  <h2>Perangkat</h2>
  <a class="subtle-link" href="{{ route('devices') }}">Kontrol</a>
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
    <div class="device-summary-main"><b>Mode siram</b><span id="wateringMode">{{ $latest?->watering_mode ?? 'AUTO' }}</span></div>
    <span class="device-state-dot state-ok"></span>
  </div>
  <div class="device-summary">
    <div class="device-summary-icon motion-icon"><x-icon name="radar" /></div>
    <div class="device-summary-main"><b>Gerakan</b><span id="motionState">{{ $latest?->motion_detected ? 'Terdeteksi' : 'Tidak ada' }}</span></div>
    <span id="motionDot" class="device-state-dot {{ $latest?->motion_detected ? 'state-active' : 'state-muted' }}"></span>
  </div>
</div>

<section id="trendSection" class="trend-card" data-dashboard-url="{{ route('dashboard.data') }}" data-trend='@json($trend)'>
  <div class="panel-heading">
    <h3>Tren 12 jam</h3>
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
    <span id="trendPointCount">{{ $readings->count() }} titik</span>
  </div>
</section>

<div class="dashboard-lower">
  <section class="panel-card">
    <div class="panel-heading">
      <h3>Log aktif</h3>
      <a class="subtle-link" href="{{ route('debug') }}">Semua</a>
    </div>
    @forelse($recentLogs as $log)
      <div class="log-row">
        <span class="log-level level-{{ $log->level }}"></span>
        <div><b translate="no">{{ $log->code }}</b><p>{{ $log->message }}</p></div>
        <time>{{ $log->occurred_at?->diffForHumans() }}</time>
      </div>
    @empty
      <div class="empty-inline">
        <span class="lottie-slot lottie-md" data-lottie-src="{{ asset('assets/lottie/check-ok.json') }}?v=12" data-lottie-loop="false" aria-hidden="true"></span>
        <div><b>Semua normal</b><p>Tidak ada error aktif.</p></div>
      </div>
    @endforelse
  </section>

  <section class="quick-panel">
    <div class="panel-heading"><h3>Akses cepat</h3></div>
    <a class="quick-action" href="{{ route('devices') }}">
      <span class="quick-action-icon"><x-icon name="sliders" /></span>
      <span><b>Kontrol perangkat</b></span>
      <i>›</i>
    </a>
    <a class="quick-action" href="{{ route('automation') }}">
      <span class="quick-action-icon"><x-icon name="clock" /></span>
      <span><b>Otomasi</b></span>
      <i>›</i>
    </a>
    <a class="quick-action" href="{{ route('debug') }}">
      <span class="quick-action-icon"><x-icon name="code" /></span>
      <span><b>Debug &amp; pemulihan</b></span>
      <i>›</i>
    </a>
  </section>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/three@0.134.0/build/three.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/vanta@0.5.24/dist/vanta.net.min.js" defer></script>
@endpush

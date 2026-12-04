@extends('layouts.app')
@section('title','Otomasi')
@section('content')
<div class="page-heading">
  <div>
    <div class="eyebrow">SMART ROUTINES</div>
    <h1>Otomasi rumah.</h1>
    <p>Aturan berjalan di ESP32. Perubahan langsung disimpan dan disinkronkan via MQTT dengan pelacakan ACK.</p>
  </div>
  <span class="status-pill status-soft"><i></i>RULE ENGINE</span>
</div>

<div class="automation-hero">
  <div>
    <span class="automation-overline">SMART GARDEN &amp; SECURITY</span>
    <h2>Biarkan rumah<br>mengurus rutinitas.</h2>
    <p>Atur ambang kelembapan penyiraman, timer kunci pintu otomatis, dan batas durasi aman pompa dari satu tempat.</p>
  </div>
  <div class="automation-orbit">◈</div>
</div>

<div class="section-title-row">
  <div><h2>Aturan otomatis</h2><p>Sesuaikan parameter dan aktif/nonaktifkan setiap aturan.</p></div>
</div>

<div class="rules-list">
  @forelse($rules as $rule)
    <article class="rule-card">
      <div class="rule-icon">
        @if($rule->rule_key==='auto_watering')♧@elseif($rule->rule_key==='door_auto_close')⌂@else盾@endif
      </div>
      <div class="rule-content">
        <div class="rule-title-row">
          <h3>{{ $rule->name }}</h3>
          <span class="rule-state {{ $rule->enabled?'enabled':'disabled' }}">{{ $rule->enabled?'Aktif':'Nonaktif' }}</span>
        </div>
        <p>{{ $rule->description }}</p>

        <form method="POST" action="{{ route('automation.update', $rule) }}" class="rule-config-form">
          @csrf
          @method('PATCH')
          @if($rule->rule_key === 'auto_watering')
            <label>Ambang kelembapan tanah
              <div class="range-wrap">
                <input type="number" min="5" max="80" name="threshold" value="{{ $rule->config['soil_threshold'] ?? 35 }}">
                <span>%</span>
              </div>
            </label>
          @elseif($rule->rule_key === 'door_auto_close')
            <label>Tutup otomatis setelah
              <div class="range-wrap">
                <input type="number" min="3" max="120" name="close_after_seconds" value="{{ $rule->config['close_after_seconds'] ?? 5 }}">
                <span>detik</span>
              </div>
            </label>
          @elseif($rule->rule_key === 'pump_safety')
            <label>Durasi maksimum pompa
              <div class="range-wrap">
                <input type="number" min="5" max="300" name="max_runtime_seconds" value="{{ $rule->config['max_runtime_seconds'] ?? 15 }}">
                <span>detik</span>
              </div>
            </label>
          @endif

          <label class="toggle-control" title="Aktifkan/Nonaktifkan aturan">
            <input type="hidden" name="enabled" value="0">
            <input type="checkbox" name="enabled" value="1" {{ $rule->enabled ? 'checked' : '' }}>
            <span class="toggle-ui"></span>
          </label>
          <button class="button button-soft button-small" type="submit">Simpan &amp; Sync</button>
        </form>
      </div>
    </article>
  @empty
    <div class="empty-state">Belum ada aturan otomasi. Jalankan database seeder untuk membuat aturan awal.</div>
  @endforelse
</div>

<div class="safety-note">
  <span>!</span>
  <div>
    <b>Aturan keselamatan tidak boleh dimatikan tanpa pertimbangan</b>
    <p>Untuk sistem nyata, firmware wajib memegang kendali safety timeout pompa dan validasi sensor, sekalipun dashboard atau broker sedang offline.</p>
  </div>
</div>
@endsection

@extends('layouts.app')
@section('title','Otomasi')
@section('content')
<div class="page-heading">
  <div>
    <h1>Otomasi.</h1>
  </div>
</div>

<div class="rules-list">
  @forelse($rules as $rule)
    <article class="rule-card">
      <div class="rule-icon">
        @if($rule->rule_key==='auto_watering')
          <x-icon name="sprout" />
        @elseif($rule->rule_key==='door_auto_close')
          <x-icon name="door" />
        @else
          <x-icon name="shield" />
        @endif
      </div>
      <div class="rule-content">
        <div class="rule-title-row">
          <h3>{{ $rule->name }}</h3>
          <span class="rule-state {{ $rule->enabled ? 'enabled' : 'disabled' }}">{{ $rule->enabled ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        <p>{{ $rule->description }}</p>

        <form method="POST" action="{{ route('automation.update', $rule) }}" class="rule-config-form">
          @csrf
          @method('PATCH')
          @if($rule->rule_key === 'auto_watering')
            <label>Ambang tanah
              <div class="range-wrap">
                <input type="number" min="5" max="80" name="threshold" value="{{ $rule->config['soil_threshold'] ?? 35 }}">
                <span>%</span>
              </div>
            </label>
          @elseif($rule->rule_key === 'door_auto_close')
            <label>Tutup otomatis
              <div class="range-wrap">
                <input type="number" min="3" max="120" name="close_after_seconds" value="{{ $rule->config['close_after_seconds'] ?? 5 }}">
                <span>detik</span>
              </div>
            </label>
          @elseif($rule->rule_key === 'pump_safety')
            <label>Durasi maks
              <div class="range-wrap">
                <input type="number" min="5" max="300" name="max_runtime_seconds" value="{{ $rule->config['max_runtime_seconds'] ?? 15 }}">
                <span>detik</span>
              </div>
            </label>
          @endif

          <label class="toggle-control" title="Aktifkan atau nonaktifkan aturan">
            <input type="hidden" name="enabled" value="0">
            <input type="checkbox" name="enabled" value="1" {{ $rule->enabled ? 'checked' : '' }}>
            <span class="toggle-ui"></span>
          </label>
          <button class="button button-soft button-small" type="submit">Simpan</button>
        </form>
      </div>
    </article>
  @empty
    <div class="empty-state">
      <div class="empty-icon"><x-icon name="sliders" /></div>
      <h3>Belum ada aturan</h3>
    </div>
  @endforelse
</div>

<div class="section-title-row section-spaced">
  <h2>Jadwal otomatis (Timer)</h2>
</div>

<div class="rules-list">
  @forelse($schedules as $schedule)
    <article class="schedule-card {{ $schedule->enabled ? '' : 'is-disabled' }}">
      <div class="schedule-time">{{ $schedule->run_time }}</div>
      <div class="schedule-info">
        <b>{{ $schedule->name }}</b>
        <span>
          @if($schedule->target_type === 'lamp')
            {{ $schedule->lamp?->name ?? 'Lampu' }} → {{ strtoupper($schedule->action) }}
          @elseif($schedule->target_type === 'lamp_all')
            Semua lampu → {{ strtoupper($schedule->action) }}
          @elseif($schedule->target_type === 'pump')
            Pompa air → {{ strtoupper($schedule->action) }}
          @else
            Pintu utama → {{ $schedule->action === 'open' ? 'Buka' : 'Kunci' }}
          @endif
          · {{ $schedule->daysLabel() }}
        </span>
      </div>
      <div class="schedule-actions">
        <form method="POST" action="{{ route('schedules.toggle', $schedule) }}">
          @csrf
          @method('PATCH')
          <button type="submit" class="button {{ $schedule->enabled ? 'button-primary' : 'button-soft' }} button-small">
            {{ $schedule->enabled ? 'Aktif' : 'Nonaktif' }}
          </button>
        </form>
        <form method="POST" action="{{ route('schedules.destroy', $schedule) }}" data-confirm="Hapus jadwal {{ $schedule->name }}?">
          @csrf
          @method('DELETE')
          <button type="submit" class="button button-outline-danger button-small" aria-label="Hapus jadwal">×</button>
        </form>
      </div>
    </article>
  @empty
    <div class="empty-state">
      <div class="empty-icon"><x-icon name="clock" /></div>
      <h3>Belum ada jadwal timer</h3>
    </div>
  @endforelse
</div>

<details class="add-lamp-box" style="margin-top:14px">
  <summary><b>+ Tambah jadwal timer</b></summary>
  <form method="POST" action="{{ route('schedules.store') }}" class="schedule-form" id="scheduleCreateForm">
    @csrf
    <label>
      Nama jadwal
      <input type="text" name="name" placeholder="Lampu Teras Sore" required maxlength="100">
    </label>
    <label>
      Jam (WIB)
      <input type="time" name="run_time" value="18:00" required>
    </label>
    <label>
      Perangkat
      <select name="target_type" id="scheduleTargetType">
        <option value="lamp">Lampu tertentu</option>
        <option value="lamp_all">Semua lampu</option>
        <option value="pump">Pompa air</option>
        <option value="door">Pintu utama</option>
      </select>
    </label>
    <label id="scheduleLampField">
      Pilih lampu
      <select name="smart_lamp_id">
        @foreach($lamps as $lamp)
          <option value="{{ $lamp->id }}">{{ $lamp->name }} (GPIO {{ $lamp->gpio_pin }})</option>
        @endforeach
      </select>
    </label>
    <label>
      Aksi
      <select name="action" id="scheduleActionSelect">
        <option value="on">Nyalakan (ON)</option>
        <option value="off">Matikan (OFF)</option>
      </select>
    </label>
    <div class="day-pills" role="group" aria-label="Hari aktif">
      @foreach([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $dayNum => $dayName)
        <label class="day-pill">
          <input type="checkbox" name="days_of_week[]" value="{{ $dayNum }}" checked>
          <span>{{ $dayName }}</span>
        </label>
      @endforeach
    </div>
    <button type="submit" class="button button-dark button-small">Simpan jadwal</button>
  </form>
</details>
@endsection

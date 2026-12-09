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
@endsection

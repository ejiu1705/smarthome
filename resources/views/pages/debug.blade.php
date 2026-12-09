@extends('layouts.app')
@section('title','Debug')
@section('content')
<div class="page-heading">
  <div>
    <h1>Debug.</h1>
  </div>
  <div class="heading-badges">
    <span class="status-pill {{ $online ? 'status-online' : 'status-offline' }}">
      <i></i>{{ $online ? 'ESP32 Online' : 'ESP32 Offline' }}
    </span>
    <span class="status-pill {{ $brokerStatus['reachable'] ? 'status-online' : 'status-soft' }}">
      <i></i>{{ $brokerStatus['reachable'] ? 'MQTT '.$brokerStatus['latency_ms'].'ms' : 'HTTP Remote' }}
    </span>
    <a href="{{ route('debug.export') }}" class="button button-soft button-small">Ekspor JSON</a>
  </div>
</div>

<div class="debug-stats debug-stats-4">
  <div><b class="danger-text">{{ $counts['error'] }}</b><span>Error</span></div>
  <div><b class="warning-text">{{ $counts['warning'] }}</b><span>Warning</span></div>
  <div><b>{{ $counts['info'] }}</b><span>Info</span></div>
  <div><b class="success-text">{{ $counts['resolved'] }}</b><span>Selesai</span></div>
</div>

<section class="panel-card recovery-panel">
  <div class="panel-heading">
    <h3>Pemulihan cepat</h3>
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
        </button>
      </form>
    @endforeach
  </div>

  @if($recentRecoveryCommands->isNotEmpty())
    <div class="recovery-history">
      @foreach($recentRecoveryCommands as $cmd)
        <div class="recovery-history-row">
          <div>
            <b>{{ str_replace('system.', '', $cmd->action) }}@if($cmd->value) ({{ $cmd->value }})@endif</b>
            <small>{{ $cmd->created_at?->format('d M, H:i:s') }}</small>
          </div>
          <span class="history-status status-{{ $cmd->status }}">{{ strtoupper($cmd->status) }}</span>
        </div>
      @endforeach
    </div>
  @endif
</section>

<details class="simulator-box">
  <summary>
    <span class="sim-summary-line"><x-icon name="zap" /> <b>Simulator ESP32</b></span>
  </summary>
  <div class="simulator-grid">
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="normal_telemetry"><button type="submit" class="recovery-btn recovery-primary"><b>Telemetri normal</b></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="soil_error"><button type="submit" class="recovery-btn recovery-danger"><b>Error sensor tanah</b></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="pump_timeout"><button type="submit" class="recovery-btn recovery-soft"><b>Timeout pompa</b></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="dht_error"><button type="submit" class="recovery-btn recovery-soft"><b>Error DHT22</b></button></form>
    <form method="POST" action="{{ route('debug.simulate') }}">@csrf<input type="hidden" name="scenario" value="door_lockout"><button type="submit" class="recovery-btn recovery-soft"><b>Lockout pintu</b></button></form>
  </div>
</details>

<div class="filter-bar-wrap">
  <form method="GET" action="{{ route('debug') }}" class="filter-bar">
    <div class="search-field">
      <span class="search-icon"><x-icon name="search" /></span>
      <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode atau pesan…">
    </div>
    <select name="level" aria-label="Filter level">
      <option value="">Semua level</option>
      @foreach(['error','critical','warning','info','debug'] as $level)
        <option value="{{ $level }}" @selected(request('level')===$level)>{{ ucfirst($level) }}</option>
      @endforeach
    </select>
    <select name="status" aria-label="Filter status">
      <option value="">Semua status</option>
      <option value="open" @selected(request('status')==='open')>Aktif</option>
      <option value="resolved" @selected(request('status')==='resolved')>Selesai</option>
    </select>
    <button type="submit" class="button button-dark button-small">Filter</button>
  </form>

  @if($counts['resolved'] > 0)
    <form method="POST" action="{{ route('debug.logs.clear-resolved') }}" data-confirm="Hapus semua log yang sudah selesai?">
      @csrf
      @method('DELETE')
      <button type="submit" class="button button-outline-danger button-small">Bersihkan ({{ $counts['resolved'] }})</button>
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
            <span class="log-state-badge state-resolved">Selesai</span>
          @else
            <span class="log-state-badge state-open">Aktif</span>
          @endif
        </div>
        <time>{{ $log->occurred_at?->format('d M Y, H:i:s') }}</time>
      </div>

      <h3>{{ $log->message }}</h3>

      <div class="suggestion-box">
        <span><x-icon name="info" /></span>
        <div>
          <p>{{ $log->suggestion ?: $diagnostics->suggestion($log->code, $log->message) }}</p>
        </div>
      </div>

      @if($log->isResolved())
        <div class="resolved-meta">
          Selesai {{ $log->resolved_at?->format('d M, H:i') }}@if($log->resolution_note) — {{ $log->resolution_note }}@endif
        </div>
      @endif

      <div class="diagnostic-actions">
        @if(!$log->isResolved() && $recovery)
          <form method="POST" action="{{ route('debug.recover') }}">
            @csrf
            <input type="hidden" name="action" value="{{ $recovery['action'] }}">
            @if($recovery['target'])<input type="hidden" name="target" value="{{ $recovery['target'] }}">@endif
            <input type="hidden" name="log_id" value="{{ $log->id }}">
            <button type="submit" class="button {{ $recovery['danger'] ? 'button-dark' : 'button-primary' }} button-small">
              {{ $recovery['label'] }}
            </button>
          </form>
        @endif

        @if(!$log->isResolved())
          <form method="POST" action="{{ route('debug.logs.resolve', $log) }}" class="resolve-inline-form">
            @csrf
            @method('PATCH')
            <input type="text" name="resolution_note" placeholder="Catatan (opsional)…" maxlength="255" class="resolve-note-input">
            <button type="submit" class="button button-soft button-small">Selesai</button>
          </form>
        @else
          <form method="POST" action="{{ route('debug.logs.resolve', $log) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="reopen" value="1">
            <button type="submit" class="button button-soft button-small">Buka lagi</button>
          </form>
        @endif
      </div>

      @if($log->context)
        <details class="log-context">
          <summary>Payload</summary>
          <pre>{{ json_encode($log->context, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
        </details>
      @endif
    </article>
  @empty
    <div class="empty-state">
      <div class="empty-icon"><x-icon name="check" /></div>
      <h3>Belum ada log</h3>
    </div>
  @endforelse
</div>

<div class="pagination-wrap">{{ $logs->links() }}</div>
@endsection

@extends('layouts.app')
@section('title','Aktivitas')
@section('content')
<div class="page-heading">
  <div>
    <h1>Aktivitas.</h1>
  </div>
</div>

<div class="activity-tabs">
  <a href="{{ route('activity') }}" class="activity-tab {{ $status === '' ? 'active' : '' }}">Semua ({{ $counts['all'] }})</a>
  <a href="{{ route('activity', ['status' => 'queued']) }}" class="activity-tab {{ $status === 'queued' ? 'active' : '' }}">Antrean ({{ $counts['queued'] }})</a>
  <a href="{{ route('activity', ['status' => 'acknowledged']) }}" class="activity-tab {{ $status === 'acknowledged' ? 'active' : '' }}">ACK ({{ $counts['acknowledged'] }})</a>
  <a href="{{ route('activity', ['status' => 'published']) }}" class="activity-tab {{ $status === 'published' ? 'active' : '' }}">Terkirim ({{ $counts['published'] }})</a>
  <a href="{{ route('activity', ['status' => 'failed']) }}" class="activity-tab {{ $status === 'failed' ? 'active' : '' }}">Gagal ({{ $counts['failed'] }})</a>
</div>

<div class="history-list">
  @forelse($commands as $command)
    <article class="history-card">
      <div class="history-icon"><x-icon name="activity" /></div>
      <div class="history-content">
        <b>{{ str_replace(['.','_'],[' · ',' '], $command->action) }}@if($command->value) ({{ $command->value }})@endif</b>
        <span>{{ $command->created_at?->format('d M Y, H:i:s') }}</span>
        @if($command->error_message)<small>{{ $command->error_message }}</small>@endif
      </div>
      <div class="history-right">
        <span class="history-status status-{{ $command->status }}">{{ ucfirst($command->status) }}</span>
        @if($command->status === 'failed')
          <form method="POST" action="{{ route('activity.retry', $command) }}">
            @csrf
            <button type="submit" class="button button-soft button-small">Kirim ulang</button>
          </form>
        @endif
      </div>
    </article>
  @empty
    <div class="empty-state">
      <div class="empty-icon"><x-icon name="clock" /></div>
      <h3>Belum ada aktivitas</h3>
      <a class="button button-primary button-small" href="{{ route('devices') }}">Buka kontrol</a>
    </div>
  @endforelse
</div>

<div class="pagination-wrap">{{ $commands->links() }}</div>
@endsection

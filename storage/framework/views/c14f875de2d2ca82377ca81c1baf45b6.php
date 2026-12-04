<?php $__env->startSection('title','Debug & Pemulihan Perangkat'); ?>
<?php $__env->startSection('content'); ?>
<div class="page-heading">
  <div>
    <div class="eyebrow">DEVICE DIAGNOSTICS &amp; RECOVERY</div>
    <h1>Debug &amp; Pemulihan.</h1>
    <p>Pantau error ESP32, kirim perintah pemulihan cepat via MQTT, jalankan simulasi, dan ekspor laporan diagnostik.</p>
  </div>
  <div class="heading-badges">
    <span class="status-pill <?php echo e($online ? 'status-online' : 'status-offline'); ?>">
      <i></i><?php echo e($online ? 'ESP32 Online' : 'ESP32 Offline'); ?>

    </span>
    <span class="status-pill <?php echo e($brokerStatus['reachable'] ? 'status-online' : 'status-offline'); ?>">
      <i></i><?php echo e($brokerStatus['reachable'] ? 'MQTT '.$brokerStatus['latency_ms'].'ms' : 'MQTT Offline'); ?>

    </span>
  </div>
</div>

<div class="debug-intro">
  <div class="debug-terminal-icon">&lt;/&gt;</div>
  <div style="flex:1">
    <b>Diagnostic &amp; Recovery Center · Kesehatan <?php echo e($health['score']); ?>% (<?php echo e($health['label']); ?>)</b>
    <p>Broker: <code><?php echo e($brokerStatus['host']); ?>:<?php echo e($brokerStatus['port']); ?></code> (<?php echo e($brokerStatus['reachable'] ? 'Terhubung' : 'Tidak terjangkau — jalankan Mosquitto'); ?>) · Wi-Fi ESP32: <?php echo e($health['wifi_rssi'] !== null ? $health['wifi_rssi'].' dBm ('.$health['wifi_label'].')' : 'Belum tersedia'); ?>.</p>
  </div>
  <a href="<?php echo e(route('debug.export')); ?>" class="button button-soft button-small">Ekspor JSON</a>
</div>

<div class="debug-stats debug-stats-4">
  <div><b class="danger-text"><?php echo e($counts['error']); ?></b><span>Error aktif</span></div>
  <div><b class="warning-text"><?php echo e($counts['warning']); ?></b><span>Warning aktif</span></div>
  <div><b><?php echo e($counts['info']); ?></b><span>Info &amp; debug</span></div>
  <div><b class="success-text"><?php echo e($counts['resolved']); ?></b><span>Selesai</span></div>
</div>

<section class="panel-card recovery-panel">
  <div class="panel-heading">
    <div>
      <h3>Aksi Pemulihan Cepat ESP32</h3>
      <p>Kirim perintah perbaikan langsung ke topik <code><?php echo e($mqttConfig['command_topic'] ?? 'smarthome/home/cmd'); ?></code></p>
    </div>
    <span class="debug-chip">MQTT RECOVERY</span>
  </div>

  <div class="recovery-grid">
    <?php $__currentLoopData = $globalActions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $act): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <form method="POST" action="<?php echo e(route('debug.recover')); ?>"
        <?php if($act['confirm']): ?> onsubmit="return confirm('<?php echo e($act['confirm']); ?>')" <?php endif; ?>>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="<?php echo e($act['action']); ?>">
        <?php if($act['target']): ?><input type="hidden" name="target" value="<?php echo e($act['target']); ?>"><?php endif; ?>
        <button type="submit" class="recovery-btn recovery-<?php echo e($act['tone']); ?>">
          <b><?php echo e($act['label']); ?></b>
          <small><?php echo e($act['hint']); ?></small>
        </button>
      </form>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </div>

  <?php if($recentRecoveryCommands->isNotEmpty()): ?>
    <div class="recovery-history">
      <div class="recovery-history-title">Status perintah pemulihan terakhir</div>
      <?php $__currentLoopData = $recentRecoveryCommands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cmd): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="recovery-history-row">
          <div>
            <b><?php echo e(str_replace('system.', '', $cmd->action)); ?><?php if($cmd->value): ?> (<?php echo e($cmd->value); ?>)<?php endif; ?></b>
            <small><?php echo e($cmd->created_at?->format('d M, H:i:s')); ?><?php if($cmd->error_message): ?> · <?php echo e(\Illuminate\Support\Str::limit($cmd->error_message, 90)); ?><?php endif; ?></small>
          </div>
          <span class="history-status status-<?php echo e($cmd->status); ?>"><?php echo e(strtoupper($cmd->status)); ?></span>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
  <?php endif; ?>
</section>

<details class="simulator-box">
  <summary>
    <span>⚡ <b>Simulator Uji Coba ESP32</b> — uji deteksi anomali, auto-heal &amp; grafik langsung tanpa perangkat fisik</span>
  </summary>
  <div class="simulator-grid">
    <form method="POST" action="<?php echo e(route('debug.simulate')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="scenario" value="normal_telemetry"><button type="submit" class="recovery-btn recovery-primary"><b>Telemetri Normal (Auto-Heal)</b><small>ESP32 jadi Online, grafik terisi, anomali pulih otomatis selesai</small></button></form>
    <form method="POST" action="<?php echo e(route('debug.simulate')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="scenario" value="soil_error"><button type="submit" class="recovery-btn recovery-danger"><b>Simulasi Error Sensor Tanah</b><small>Memicu SOIL_SENSOR_INVALID (ADC 4095)</small></button></form>
    <form method="POST" action="<?php echo e(route('debug.simulate')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="scenario" value="pump_timeout"><button type="submit" class="recovery-btn recovery-soft"><b>Simulasi Timeout Pompa</b><small>Memicu PUMP_MAX_RUNTIME &amp; safety lock aktif</small></button></form>
    <form method="POST" action="<?php echo e(route('debug.simulate')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="scenario" value="dht_error"><button type="submit" class="recovery-btn recovery-soft"><b>Simulasi Error DHT22</b><small>Memicu DHT_READ_FAILED (suhu &amp; kelembapan null)</small></button></form>
    <form method="POST" action="<?php echo e(route('debug.simulate')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="scenario" value="door_lockout"><button type="submit" class="recovery-btn recovery-soft"><b>Simulasi Lockout Pintu</b><small>Memicu DOOR_LOCKOUT akibat salah PIN berulang</small></button></form>
  </div>
</details>

<div class="filter-bar-wrap">
  <form method="GET" action="<?php echo e(route('debug')); ?>" class="filter-bar">
    <div class="search-field">
      <span>⌕</span>
      <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="Cari kode, modul, atau pesan error">
    </div>
    <select name="level">
      <option value="">Semua level</option>
      <?php $__currentLoopData = ['error','critical','warning','info','debug']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $level): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($level); ?>" <?php if(request('level')===$level): echo 'selected'; endif; ?>><?php echo e(ucfirst($level)); ?></option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <select name="status">
      <option value="">Semua status</option>
      <option value="open" <?php if(request('status')==='open'): echo 'selected'; endif; ?>>Belum selesai</option>
      <option value="resolved" <?php if(request('status')==='resolved'): echo 'selected'; endif; ?>>Sudah selesai</option>
    </select>
    <button class="button button-dark button-small">Filter</button>
  </form>

  <?php if($counts['resolved'] > 0): ?>
    <form method="POST" action="<?php echo e(route('debug.logs.clear-resolved')); ?>" onsubmit="return confirm('Hapus semua log yang sudah ditandai selesai?')">
      <?php echo csrf_field(); ?>
      <?php echo method_field('DELETE'); ?>
      <button type="submit" class="button button-outline-danger button-small">Bersihkan <?php echo e($counts['resolved']); ?> selesai</button>
    </form>
  <?php endif; ?>
</div>

<div class="diagnostic-list">
  <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <?php $recovery = $diagnostics->recoveryAction($log->code, $log->message, $log->level); ?>
    <article class="diagnostic-card <?php echo e($log->isResolved() ? 'diagnostic-resolved' : ''); ?>">
      <div class="diagnostic-top">
        <div>
          <span class="log-level level-<?php echo e($log->level); ?>"></span>
          <span class="diagnostic-module"><?php echo e($log->module ?: 'system'); ?></span>
          <span class="diagnostic-code"><?php echo e($log->code); ?></span>
          <?php if($log->isResolved()): ?>
            <span class="log-state-badge state-resolved">SELESAI</span>
          <?php else: ?>
            <span class="log-state-badge state-open">AKTIF</span>
          <?php endif; ?>
        </div>
        <time><?php echo e($log->occurred_at?->format('d M Y, H:i:s')); ?></time>
      </div>

      <h3><?php echo e($log->message); ?></h3>

      <div class="suggestion-box">
        <span>?</span>
        <div>
          <b>Saran pemeriksaan</b>
          <p><?php echo e($log->suggestion ?: $diagnostics->suggestion($log->code, $log->message)); ?></p>
        </div>
      </div>

      <?php if($log->isResolved()): ?>
        <div class="resolved-meta">
          Ditandai selesai <?php echo e($log->resolved_at?->format('d M Y, H:i')); ?><?php if($log->resolver): ?> oleh <?php echo e($log->resolver->name); ?><?php endif; ?>
          <?php if($log->resolution_note): ?> — <?php echo e($log->resolution_note); ?><?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="diagnostic-actions">
        <?php if(!$log->isResolved() && $recovery): ?>
          <form method="POST" action="<?php echo e(route('debug.recover')); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="<?php echo e($recovery['action']); ?>">
            <?php if($recovery['target']): ?><input type="hidden" name="target" value="<?php echo e($recovery['target']); ?>"><?php endif; ?>
            <input type="hidden" name="log_id" value="<?php echo e($log->id); ?>">
            <button type="submit" class="button <?php echo e($recovery['danger'] ? 'button-dark' : 'button-primary'); ?> button-small" title="<?php echo e($recovery['description']); ?>">
              <?php echo e($recovery['label']); ?>

            </button>
          </form>
        <?php endif; ?>

        <?php if(!$log->isResolved()): ?>
          <form method="POST" action="<?php echo e(route('debug.logs.resolve', $log)); ?>" class="resolve-inline-form">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PATCH'); ?>
            <input type="text" name="resolution_note" placeholder="Catatan perbaikan (opsional)" maxlength="255" class="resolve-note-input">
            <button type="submit" class="button button-soft button-small">Tandai Selesai</button>
          </form>
        <?php else: ?>
          <form method="POST" action="<?php echo e(route('debug.logs.resolve', $log)); ?>">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PATCH'); ?>
            <input type="hidden" name="reopen" value="1">
            <button type="submit" class="button button-soft button-small">Buka Kembali</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if($log->context): ?>
        <details class="log-context">
          <summary>Lihat context payload</summary>
          <pre><?php echo e(json_encode($log->context, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)); ?></pre>
        </details>
      <?php endif; ?>
    </article>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <div class="empty-state">
      <div class="empty-icon">✓</div>
      <h3>Tidak ada log yang cocok</h3>
      <p>Ketika ESP32 mengirim log ke topik MQTT <code><?php echo e($mqttConfig['log_topic'] ?? 'smarthome/home/log'); ?></code>, endpoint HTTP fallback, atau melalui Simulator di atas, log akan muncul di sini.</p>
    </div>
  <?php endif; ?>
</div>

<div class="pagination-wrap"><?php echo e($logs->links()); ?></div>

<details class="debug-code-help">
  <summary><b>Panduan koneksi ESP32 (MQTT, Recovery &amp; HTTP Fallback)</b></summary>
  <pre>MQTT Broker : <?php echo e($mqttConfig['host'] ?? '127.0.0.1'); ?>:<?php echo e($mqttConfig['port'] ?? 1883); ?>

Topic Log   : <?php echo e($mqttConfig['log_topic'] ?? 'smarthome/home/log'); ?>

Topic Cmd   : <?php echo e($mqttConfig['command_topic'] ?? 'smarthome/home/cmd'); ?>

Topic ACK   : <?php echo e($mqttConfig['ack_topic'] ?? 'smarthome/home/ack'); ?>

HTTP Log    : POST <?php echo e(url('/api/v1/device/log')); ?> (Header: X-Device-Token)

Contoh payload log dari ESP32:
{
  "device_id": "esp32-main",
  "level": "error",
  "module": "soil_sensor",
  "code": "SOIL_SENSOR_INVALID",
  "message": "Soil sensor reading out of range",
  "context": { "raw": 4095 }
}

Contoh perintah recovery yang dikirim halaman ini ke <?php echo e($mqttConfig['command_topic'] ?? 'smarthome/home/cmd'); ?>:
{
  "device_id": "esp32-main",
  "request_id": "UUID",
  "device": "system",
  "action": "reset_pump_lock | reset_door_lockout | reinit_sensor | safe_mode | ping_status | restart",
  "target": "all | dht | soil | ultrasonic | servo | pump | door",
  "source": "web-debug"
}</pre>
</details>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\smarthome_webapp\resources\views/pages/debug.blade.php ENDPATH**/ ?>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.togglePassword);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Sembunyikan' : 'Lihat';
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm || 'Kirim perintah ke perangkat?')) event.preventDefault();
    });
  });

  const renderTrend = (trendData) => {
    const trendSvg = document.getElementById('sensorTrend');
    if (!trendSvg || !Array.isArray(trendData)) return;
    const makePoints = (key) => {
      const values = trendData.map((item) => Number(item[key])).filter((value) => Number.isFinite(value));
      if (!values.length) return '';
      const min = Math.min(...values), max = Math.max(...values), range = max - min || 1;
      const width = 620, height = 112, left = 10, top = 16;
      return trendData.map((item, index) => {
        const value = Number(item[key]);
        if (!Number.isFinite(value)) return null;
        const x = left + (trendData.length <= 1 ? width / 2 : index * width / (trendData.length - 1));
        const y = top + height - ((value - min) / range) * height;
        return `${x},${y}`;
      }).filter(Boolean).join(' ');
    };
    document.getElementById('tempTrendLine')?.setAttribute('points', makePoints('temperature'));
    document.getElementById('soilTrendLine')?.setAttribute('points', makePoints('soil'));
    const countEl = document.getElementById('trendPointCount');
    if (countEl) countEl.textContent = `${trendData.length} titik data tersimpan`;
  };

  renderTrend(window.smartHomeTrendData || []);

  const dashboardUrl = window.smartHomeDashboardUrl;
  if (dashboardUrl) {
    const text = (id, value, suffix = '') => {
      const el = document.getElementById(id);
      if (el && value !== null && value !== undefined) el.textContent = `${value}${suffix}`;
    };
    const statusBadge = document.getElementById('connectionBadge');
    async function refreshDashboard() {
      try {
        const response = await fetch(dashboardUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) return;
        const data = await response.json();
        const r = data.reading || {};
        if (statusBadge) {
          statusBadge.className = `status-pill ${data.online ? 'status-online' : 'status-offline'}`;
          statusBadge.querySelector('span').textContent = data.online ? 'Online' : 'Menunggu koneksi';
        }
        if (data.health) {
          text('healthScore', `${data.health.score}% · ${data.health.label}`);
          if (data.health.wifi_rssi !== null && data.health.wifi_rssi !== undefined) {
            text('wifiSignal', `${data.health.wifi_rssi} dBm · ${data.health.wifi_label}`);
          }
        }
        if (data.last_seen) {
          const date = new Date(data.last_seen);
          text('lastSeen', date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }));
        }
        text('temperatureValue', r.temperature_c);
        text('humidityValue', r.air_humidity);
        text('soilValue', r.soil_percent);
        text('soilRaw', r.soil_raw);
        text('lightValue', r.light_percent);
        text('lightRaw', r.light_raw);
        if (r.door_open !== null && r.door_open !== undefined) text('doorState', r.door_open ? 'Terbuka' : 'Terkunci');
        if (r.pump_on !== null && r.pump_on !== undefined) text('pumpState', r.pump_on ? 'Menyala' : 'Mati');
        text('wateringMode', r.watering_mode || '—');
        if (r.motion_detected !== null && r.motion_detected !== undefined) text('motionState', r.motion_detected ? 'Terdeteksi' : 'Tidak ada');
        text('dhtStatus', (r.payload || {}).dht_sensor || '—');
        text('soilStatus', (r.payload || {}).soil_sensor || '—');
        if (Array.isArray(data.trend)) renderTrend(data.trend);
      } catch (error) {
        // The dashboard keeps the last known sensor values when polling is unavailable.
      }
    }
    refreshDashboard();
    window.setInterval(refreshDashboard, 5000);
  }
});

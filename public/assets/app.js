document.addEventListener('DOMContentLoaded', () => {
  // Register PWA Service Worker without inline script (strict CSP compliant)
  const swUrl = document.body.dataset.swUrl;
  if (swUrl && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register(swUrl).catch(() => {}));
  }

  // Android PWA Install prompt banner
  let deferredInstallPrompt = null;
  const installBanner = document.getElementById('installAppBanner');
  const installBtn = document.getElementById('installAppBtn');
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    if (installBanner) installBanner.style.display = 'flex';
  });
  if (installBtn) {
    installBtn.addEventListener('click', async () => {
      if (!deferredInstallPrompt) return;
      deferredInstallPrompt.prompt();
      try { await deferredInstallPrompt.userChoice; } catch (_) {}
      deferredInstallPrompt = null;
      if (installBanner) installBanner.style.display = 'none';
    });
  }
  window.addEventListener('appinstalled', () => {
    if (installBanner) installBanner.style.display = 'none';
  });

  // Password visibility toggles
  document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.togglePassword);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Sembunyikan' : 'Lihat';
      button.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });

  // Live network offline/online indicator for Android & mobile PWA
  const networkBanner = document.getElementById('networkBanner');
  const syncNetworkBanner = () => {
    if (!networkBanner) return;
    networkBanner.hidden = navigator.onLine !== false;
  };
  window.addEventListener('offline', () => {
    syncNetworkBanner();
    showToast('Koneksi internet terputus.', 'warning');
  });
  window.addEventListener('online', () => {
    syncNetworkBanner();
    showToast('Koneksi internet tersambung kembali.', 'success');
  });
  syncNetworkBanner();

  // Instant bottom-nav feedback + touchstart prefetch so Android menu switches feel native
  const prefetchedUrls = new Set();
  const prefetchUrl = (href) => {
    if (!href || prefetchedUrls.has(href) || href === window.location.href) return;
    prefetchedUrls.add(href);
    const link = document.createElement('link');
    link.rel = 'prefetch';
    link.href = href;
    document.head.appendChild(link);
  };
  const navLoader = document.getElementById('navLoader');
  document.querySelectorAll('.bottom-nav a, .topbar a').forEach((link) => {
    link.addEventListener('pointerdown', () => prefetchUrl(link.href), { passive: true });
    link.addEventListener('click', (e) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || link.href === window.location.href) return;
      if (link.closest('.bottom-nav')) {
        document.querySelectorAll('.bottom-nav a.active').forEach((a) => a.classList.remove('active'));
        link.classList.add('active');
      }
      if (navLoader) navLoader.classList.add('is-loading');
    });
  });

  // Re-enable submit buttons and hide top loader when returning via Android back cache (bfcache)
  window.addEventListener('pageshow', () => {
    if (navLoader) navLoader.classList.remove('is-loading');
    document.querySelectorAll('button[aria-busy="true"]').forEach((btn) => {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      if (btn.dataset.originalText) {
        btn.textContent = btn.dataset.originalText;
        delete btn.dataset.originalText;
      }
    });
  });

  // Instant floating toast feedback for AJAX controls (zero page reload)
  let toastTimer = null;
  const showToast = (message, tone = 'success') => {
    const el = document.getElementById('liveToast');
    if (!el || !message) return;
    el.textContent = message;
    el.className = `live-toast toast-${tone}`;
    el.hidden = false;
    requestAnimationFrame(() => el.classList.add('is-visible'));
    if (toastTimer) window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
      el.classList.remove('is-visible');
      window.setTimeout(() => { el.hidden = true; }, 220);
    }, 2800);
  };

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const applyLampCardState = (lampKey, isOn) => {
    const card = document.querySelector(`.lamp-card[data-lamp-card="${CSS.escape(lampKey)}"]`);
    if (card) {
      card.classList.toggle('lamp-on', isOn);
      const bulb = card.querySelector('.lamp-bulb');
      if (bulb) bulb.classList.toggle('is-lit', isOn);
      const pill = card.querySelector('.lamp-pill');
      if (pill) {
        pill.className = `lamp-pill ${isOn ? 'on' : 'off'}`;
        pill.textContent = isOn ? 'ON' : 'OFF';
      }
      const toggleForm = card.querySelector('form[data-async-lamp="card"]');
      if (toggleForm) {
        const stateInput = toggleForm.querySelector('input[name="state"]');
        if (stateInput) stateInput.value = isOn ? 'off' : 'on';
        const btn = toggleForm.querySelector('button[type="submit"]');
        if (btn) {
          btn.className = `button ${isOn ? 'button-soft' : 'button-primary'} button-small button-full`;
          btn.textContent = isOn ? 'Matikan' : 'Nyalakan';
        }
      }
      if (window.gsap) window.gsap.fromTo(card, { scale: 0.97 }, { scale: 1, duration: 0.24, ease: 'back.out(2)' });
    }
    const chip = document.querySelector(`.quick-lamp-chip[data-lamp-key="${CSS.escape(lampKey)}"]`);
    if (chip) {
      chip.classList.toggle('is-on', isOn);
      const label = chip.querySelector('small');
      if (label) label.textContent = isOn ? 'ON' : 'OFF';
      const stateInput = chip.closest('form')?.querySelector('input[name="state"]');
      if (stateInput) stateInput.value = isOn ? 'off' : 'on';
      if (window.gsap) window.gsap.fromTo(chip, { scale: 0.95 }, { scale: 1, duration: 0.22, ease: 'back.out(2)' });
    }
  };

  // Instant AJAX handlers for manual lamps & remote device commands (progressive enhancement)
  document.querySelectorAll('form[data-async-lamp], form[data-async-command]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
      }
      event.preventDefault();
      const submitter = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
      if (submitter && submitter.disabled) return;
      if (submitter) {
        submitter.disabled = true;
        submitter.setAttribute('aria-busy', 'true');
      }

      try {
        const endpoint = form.getAttribute('action') || window.location.href;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken,
          },
          credentials: 'same-origin',
          body: new FormData(form),
        });

        if (res.status === 419 || res.status === 401) {
          window.location.reload();
          return;
        }
        const data = await res.json();

        if (form.dataset.asyncLamp === 'chip' || form.dataset.asyncLamp === 'card') {
          if (data.lamp) applyLampCardState(data.lamp.lamp_key, Boolean(data.lamp.is_on));
          if (typeof data.lamps_on_count === 'number' && typeof data.lamps_total === 'number') {
            const sum = document.getElementById('lampsSummary');
            if (sum) sum.textContent = `${data.lamps_on_count} / ${data.lamps_total}`;
          }
        } else if (form.dataset.asyncLamp === 'all' && typeof data.all_state === 'boolean') {
          document.querySelectorAll('.lamp-card[data-lamp-card]').forEach((el) => {
            applyLampCardState(el.dataset.lampCard, data.all_state);
          });
        } else if (form.hasAttribute('data-async-command') && data.ok) {
          if (data.device === 'door') {
            const el = document.getElementById('deviceDoorState');
            if (el) el.textContent = data.action === 'open' ? 'Terbuka' : 'Terkunci';
          } else if (data.device === 'pump') {
            const el = document.getElementById('devicePumpState');
            if (el) el.textContent = data.action === 'on' ? 'Menyala' : 'Mati';
          } else if (data.device === 'watering_mode') {
            document.querySelectorAll('.mode-choice').forEach((btn) => {
              const btnAction = btn.closest('form')?.querySelector('input[name="action"]')?.value;
              const active = btnAction === data.action;
              btn.classList.toggle('selected', active);
              btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
          }
        }

        const tone = data.ok ? (data.warning ? 'warning' : 'success') : 'error';
        showToast(data.message || (data.ok ? 'Perintah dikirim.' : 'Gagal mengirim perintah.'), tone);
      } catch (_) {
        showToast('Koneksi bermasalah. Coba lagi.', 'error');
      } finally {
        if (submitter) {
          submitter.disabled = false;
          submitter.removeAttribute('aria-busy');
        }
      }
    });
  });

  // Schedule form target_type -> lamp picker & action dropdown sync (strict CSP compliant)
  const targetSelect = document.getElementById('scheduleTargetType');
  const lampField = document.getElementById('scheduleLampField');
  const actionSelect = document.getElementById('scheduleActionSelect');
  if (targetSelect && lampField && actionSelect) {
    const syncScheduleFields = () => {
      const target = targetSelect.value;
      lampField.style.display = target === 'lamp' ? '' : 'none';
      const isDoor = target === 'door';
      actionSelect.innerHTML = isDoor
        ? '<option value="close">Kunci (Close)</option><option value="open">Buka (Open)</option>'
        : '<option value="on">Nyalakan (ON)</option><option value="off">Matikan (OFF)</option>';
    };
    targetSelect.addEventListener('change', syncScheduleFields);
    syncScheduleFields();
  }

  // Confirmations + double-submit loading feedback on standard POST/PATCH/DELETE forms
  document.querySelectorAll('form:not([data-async-lamp]):not([data-async-command])').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (form.dataset.confirm && !window.confirm(form.dataset.confirm || 'Kirim perintah ke perangkat?')) {
        event.preventDefault();
        return;
      }
      const method = (form.getAttribute('method') || 'GET').toUpperCase();
      if (method !== 'GET') {
        const submitter = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (submitter && !submitter.disabled) {
          submitter.disabled = true;
          submitter.setAttribute('aria-busy', 'true');
          if (!submitter.classList.contains('recovery-btn') && !submitter.classList.contains('mode-choice') && !submitter.classList.contains('quick-lamp-chip')) {
            submitter.dataset.originalText = submitter.textContent;
            submitter.textContent = 'Memproses…';
          }
        }
      }
    });
  });

  // SVG Trend Chart renderer (handles 0, 1, or N points with gradient area + dots)
  const renderTrend = (trendData) => {
    const trendSvg = document.getElementById('sensorTrend');
    if (!trendSvg || !Array.isArray(trendData)) return;

    const width = 620;
    const height = 104;
    const left = 10;
    const top = 18;
    const baselineY = top + height + 10;

    const buildSeries = (key) => {
      const valid = trendData
        .map((item, index) => ({ index, val: Number(item[key]), time: item.time }))
        .filter((p) => Number.isFinite(p.val));

      if (!valid.length) return { line: '', area: '', coords: [] };

      const values = valid.map((p) => p.val);
      const min = Math.min(...values);
      const max = Math.max(...values);
      const range = max - min || 1;
      const total = Math.max(1, trendData.length - 1);

      const coords = valid.map((p) => {
        const x = trendData.length <= 1 ? left + width / 2 : left + (p.index * width) / total;
        const y = trendData.length <= 1 ? top + height / 2 : top + height - ((p.val - min) / range) * height;
        return { x: Number(x.toFixed(1)), y: Number(y.toFixed(1)), val: p.val, time: p.time };
      });

      const line = coords.map((c) => `${c.x},${c.y}`).join(' ');
      const area = coords.length > 1
        ? `${coords[0].x},${baselineY} ${line} ${coords[coords.length - 1].x},${baselineY}`
        : '';

      return { line, area, coords };
    };

    const temp = buildSeries('temperature');
    const soil = buildSeries('soil');

    document.getElementById('tempTrendLine')?.setAttribute('points', temp.line);
    document.getElementById('soilTrendLine')?.setAttribute('points', soil.line);
    document.getElementById('tempTrendArea')?.setAttribute('points', temp.area);
    document.getElementById('soilTrendArea')?.setAttribute('points', soil.area);

    const dotsGroup = document.getElementById('trendDots');
    if (dotsGroup) {
      const ns = 'http://www.w3.org/2000/svg';
      dotsGroup.innerHTML = '';
      const addDot = (c, color, label) => {
        const circle = document.createElementNS(ns, 'circle');
        circle.setAttribute('cx', String(c.x));
        circle.setAttribute('cy', String(c.y));
        circle.setAttribute('r', trendData.length <= 3 ? '5' : '3.5');
        circle.setAttribute('fill', color);
        circle.setAttribute('stroke', '#ffffff');
        circle.setAttribute('stroke-width', '2');
        const title = document.createElementNS(ns, 'title');
        title.textContent = `${label}: ${c.val} (${c.time || ''})`;
        circle.appendChild(title);
        dotsGroup.appendChild(circle);
      };
      const tempDots = temp.coords.length <= 8 ? temp.coords : [temp.coords[temp.coords.length - 1]];
      const soilDots = soil.coords.length <= 8 ? soil.coords : [soil.coords[soil.coords.length - 1]];
      tempDots.filter(Boolean).forEach((c) => addDot(c, '#dc9a5d', 'Suhu (°C)'));
      soilDots.filter(Boolean).forEach((c) => addDot(c, '#4b9b70', 'Tanah (%)'));
    }

    const countEl = document.getElementById('trendPointCount');
    if (countEl) countEl.textContent = `${trendData.length} titik`;

    const rangeEl = document.getElementById('trendTimeRange');
    if (rangeEl && trendData.length >= 2) {
      const first = trendData[0]?.time;
      const last = trendData[trendData.length - 1]?.time;
      if (first && last) rangeEl.textContent = `${first} — ${last}`;
    }
  };

  const trendCard = document.getElementById('trendSection');
  if (trendCard && trendCard.dataset.trend) {
    try {
      renderTrend(JSON.parse(trendCard.dataset.trend));
    } catch (_) {}
  }

  // Dashboard 5s live polling (reads URL from data-dashboard-url; strict CSP compliant)
  const dashboardUrl = trendCard?.dataset.dashboardUrl;
  if (dashboardUrl) {
    const setText = (id, value, suffix = '') => {
      const el = document.getElementById(id);
      if (el && value !== null && value !== undefined) {
        el.textContent = `${value}${suffix}`;
      }
    };
    const statusBadge = document.getElementById('connectionBadge');

    let pollTimer = null;

    async function refreshDashboard() {
      if (document.hidden) return;
      try {
        const response = await fetch(dashboardUrl, {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
        });
        if (response.status === 401 || response.status === 419 || response.redirected) {
          if (pollTimer) window.clearInterval(pollTimer);
          return;
        }
        if (!response.ok) return;
        const data = await response.json();
        const r = data.reading || {};

        if (statusBadge) {
          statusBadge.className = `status-pill ${data.online ? 'status-online' : 'status-offline'}`;
          const span = statusBadge.querySelector('span');
          if (span) span.textContent = data.online ? 'Online' : 'Offline';
        }
        if (data.health) {
          setText('healthScore', `${data.health.score}% · ${data.health.label}`);
          if (data.health.wifi_rssi !== null && data.health.wifi_rssi !== undefined) {
            setText('wifiSignal', `${data.health.wifi_rssi} dBm`);
          }
        }
        if (data.last_seen) {
          const date = new Date(data.last_seen);
          setText('lastSeen', date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }));
        }

        const errBanner = document.getElementById('activeErrorBanner');
        const errTitle = document.getElementById('activeErrorTitle');
        if (errBanner && typeof data.open_error_count === 'number') {
          errBanner.style.display = data.open_error_count > 0 ? '' : 'none';
          if (errTitle) errTitle.textContent = `${data.open_error_count} error aktif — buka Debug`;
        }
        if (typeof data.lamps_on_count === 'number' && typeof data.lamps_total === 'number') {
          setText('lampsSummary', `${data.lamps_on_count} / ${data.lamps_total}`);
        }
        if (Array.isArray(data.lamps)) {
          data.lamps.forEach((lamp) => {
            const chip = document.querySelector(`.quick-lamp-chip[data-lamp-key="${CSS.escape(lamp.lamp_key)}"]`);
            if (!chip) return;
            chip.classList.toggle('is-on', Boolean(lamp.is_on));
            const label = chip.querySelector('small');
            if (label) label.textContent = lamp.is_on ? 'ON' : 'OFF';
            const stateInput = chip.closest('form')?.querySelector('input[name="state"]');
            if (stateInput) stateInput.value = lamp.is_on ? 'off' : 'on';
          });
        }

        setText('temperatureValue', r.temperature_c);
        setText('humidityValue', r.air_humidity);
        setText('soilValue', r.soil_percent);
        setText('soilRaw', r.soil_raw);
        setText('lightValue', r.light_percent);
        setText('lightRaw', r.light_raw);
        if (r.door_open !== null && r.door_open !== undefined) setText('doorState', r.door_open ? 'Terbuka' : 'Terkunci');
        if (r.pump_on !== null && r.pump_on !== undefined) setText('pumpState', r.pump_on ? 'Menyala' : 'Mati');
        setText('wateringMode', r.watering_mode || '—');
        if (r.motion_detected !== null && r.motion_detected !== undefined) setText('motionState', r.motion_detected ? 'Terdeteksi' : 'Tidak ada');
        setText('dhtStatus', (r.payload || {}).dht_sensor || '—');
        setText('soilStatus', (r.payload || {}).soil_sensor || '—');

        const doorDot = document.getElementById('doorDot');
        if (doorDot) doorDot.className = `device-state-dot ${data.online ? 'state-ok' : 'state-muted'}`;
        const pumpDot = document.getElementById('pumpDot');
        if (pumpDot) pumpDot.className = `device-state-dot ${r.pump_on ? 'state-active' : 'state-muted'}`;
        const motionDot = document.getElementById('motionDot');
        if (motionDot) motionDot.className = `device-state-dot ${r.motion_detected ? 'state-active' : 'state-muted'}`;

        if (Array.isArray(data.trend)) renderTrend(data.trend);
      } catch (_) {
        // Keep last known sensor values when polling is temporarily unavailable.
      }
    }

    pollTimer = window.setInterval(refreshDashboard, 5000);
  }
});

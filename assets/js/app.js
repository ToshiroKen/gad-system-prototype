/**
 * Shared Client Utilities, CSRF Fetch Wrapper, Toasts, and Pure-SVG Charts
 * Zero external CDN dependencies.
 */

const SEX_COLORS = {
  male: '#2563eb',
  female: '#db2777',
  nb: '#0d9488'
};

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

function getUserRole() {
  const meta = document.querySelector('meta[name="user-role"]');
  return meta ? meta.getAttribute('content') : 'viewer';
}

function canEdit() {
  const r = getUserRole();
  return r === 'admin' || r === 'staff';
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function fmtNum(val) {
  return Number(val || 0).toLocaleString('en-US');
}

function showToast(message, type = 'info') {
  const container = document.getElementById('toastContainer');
  if (!container) return;
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.textContent = message;
  container.appendChild(el);
  setTimeout(() => {
    el.remove();
  }, 4200);
}

async function apiFetch(url, options = {}) {
  const headers = new Headers(options.headers || {});
  const csrf = getCsrfToken();
  if (csrf) {
    headers.set('X-CSRF-Token', csrf);
  }
  if (!(options.body instanceof FormData) && !headers.has('Content-Type') && options.method && options.method !== 'GET') {
    headers.set('Content-Type', 'application/json');
  }

  const resp = await fetch(url, { ...options, headers });
  const data = await resp.json().catch(() => ({ ok: false, error: `HTTP ${resp.status}` }));
  if (!resp.ok || data.ok === false) {
    const err = new Error(data.error || `Request failed (${resp.status})`);
    err.payload = data;
    throw err;
  }
  return data;
}

// Sidebar mobile toggle & logout
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('appSidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  }

  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', async () => {
      try {
        await apiFetch('api/auth.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'logout' })
        });
      } catch (_) {}
      window.location.href = 'index.php';
    });
  }
});

/**
 * Pure-SVG Horizontal Stacked Bar Chart
 * items: [{ label, male, female, nb }]
 */
function renderStackedBarChart(containerId, items) {
  const el = document.getElementById(containerId);
  if (!el) return;
  if (!items || items.length === 0) {
    el.innerHTML = '<div class="empty-cell">No data available for chart.</div>';
    return;
  }

  const maxTotal = Math.max(1, ...items.map(i => (Number(i.male) + Number(i.female) + Number(i.nb))));
  const rowH = 30;
  const labelW = 185;
  const barAreaW = 330;
  const valW = 65;
  const width = labelW + barAreaW + valW;
  const height = items.length * rowH + 10;

  let svg = `<svg viewBox="0 0 ${width} ${height}" width="100%" height="${height}" role="img" aria-label="Sex-disaggregated bar chart">`;
  items.forEach((item, idx) => {
    const y = idx * rowH + 6;
    const m = Number(item.male) || 0;
    const f = Number(item.female) || 0;
    const n = Number(item.nb) || 0;
    const tot = m + f + n;

    const mW = (m / maxTotal) * barAreaW;
    const fW = (f / maxTotal) * barAreaW;
    const nW = (n / maxTotal) * barAreaW;

    const shortLabel = item.label.length > 26 ? item.label.slice(0, 25) + '…' : item.label;
    svg += `<text x="0" y="${y + 15}" font-size="11.5" fill="#152230">${escapeHtml(shortLabel)}</text>`;
    svg += `<rect x="${labelW}" y="${y + 3}" width="${barAreaW}" height="16" rx="3" fill="#e9eff6"/>`;

    let curX = labelW;
    if (mW > 0) {
      svg += `<rect x="${curX}" y="${y + 3}" width="${mW.toFixed(1)}" height="16" fill="${SEX_COLORS.male}"><title>${escapeHtml(item.label)} — Male: ${fmtNum(m)}</title></rect>`;
      curX += mW;
    }
    if (fW > 0) {
      svg += `<rect x="${curX}" y="${y + 3}" width="${fW.toFixed(1)}" height="16" fill="${SEX_COLORS.female}"><title>${escapeHtml(item.label)} — Female: ${fmtNum(f)}</title></rect>`;
      curX += fW;
    }
    if (nW > 0) {
      svg += `<rect x="${curX}" y="${y + 3}" width="${nW.toFixed(1)}" height="16" fill="${SEX_COLORS.nb}"><title>${escapeHtml(item.label)} — Non-Binary: ${fmtNum(n)}</title></rect>`;
    }
    svg += `<text x="${labelW + barAreaW + 8}" y="${y + 15}" font-size="11.5" font-weight="600" fill="#0f3d5e">${fmtNum(tot)}</text>`;
  });
  svg += '</svg>';
  svg += `
    <div class="chart-legend">
      <span class="legend-item"><span class="legend-swatch" style="background:${SEX_COLORS.male}"></span>Male</span>
      <span class="legend-item"><span class="legend-swatch" style="background:${SEX_COLORS.female}"></span>Female</span>
      <span class="legend-item"><span class="legend-swatch" style="background:${SEX_COLORS.nb}"></span>Non-Binary</span>
    </div>`;
  el.innerHTML = svg;
}

/**
 * Pure-SVG Donut Chart for Male / Female / Non-Binary
 */
function renderSexDonutChart(containerId, male, female, nb) {
  const el = document.getElementById(containerId);
  if (!el) return;
  const total = male + female + nb;
  if (total <= 0) {
    el.innerHTML = '<div class="empty-cell">No counts recorded yet.</div>';
    return;
  }

  const r = 68;
  const c = 2 * Math.PI * r;
  const segs = [
    { label: 'Male', val: male, color: SEX_COLORS.male },
    { label: 'Female', val: female, color: SEX_COLORS.female },
    { label: 'Non-Binary', val: nb, color: SEX_COLORS.nb }
  ];

  let offset = 0;
  let circles = '';
  segs.forEach(s => {
    const len = (s.val / total) * c;
    if (len > 0) {
      circles += `<circle cx="95" cy="95" r="${r}" fill="none" stroke="${s.color}" stroke-width="26" stroke-dasharray="${len.toFixed(2)} ${(c - len).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}"><title>${s.label}: ${fmtNum(s.val)} (${((s.val / total) * 100).toFixed(1)}%)</title></circle>`;
      offset += len;
    }
  });

  el.innerHTML = `
    <div>
      <svg width="190" height="190" viewBox="0 0 190 190" style="display:block;margin:0 auto;">
        <g transform="rotate(-90 95 95)">${circles}</g>
        <text x="95" y="90" text-anchor="middle" font-size="11" fill="#475b70">TOTAL</text>
        <text x="95" y="109" text-anchor="middle" font-size="17" font-weight="700" fill="#0b2d47">${fmtNum(total)}</text>
      </svg>
      <div class="chart-legend">
        ${segs.map(s => `<span class="legend-item"><span class="legend-swatch" style="background:${s.color}"></span>${s.label}: <strong>${fmtNum(s.val)}</strong> (${((s.val / total) * 100).toFixed(1)}%)</span>`).join('')}
      </div>
    </div>
  `;
}

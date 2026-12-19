/**
 * Shared Client Utilities, CSRF Fetch Wrapper, Toasts, and Pure-SVG Charts
 * Zero external CDN dependencies.
 */

/** Reads a theme token from styles.css at render time; the old hex is the fallback when the variable is empty. */
function cssVar(name, fallback) {
  const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  return value || fallback;
}

// Sex series colours: styles.css (--male, --female, --nb) is the single source.
const SEX_COLORS = {
  get male() { return cssVar('--male', '#2563eb'); },
  get female() { return cssVar('--female', '#db2777'); },
  get nb() { return cssVar('--nb', '#0d9488'); }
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

/** JSON for an inline handler attribute: a raw ' or " in a name (e.g. "Em's Bo.") would end the attribute. */
function jsonAttr(value) {
  return escapeHtml(JSON.stringify(value));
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
    const setDrawer = (open) => {
      sidebar.classList.toggle('open', open);
      toggle.setAttribute('aria-expanded', String(open));
    };
    toggle.addEventListener('click', () => setDrawer(!sidebar.classList.contains('open')));
    // The drawer closes on a tap outside it and on Escape.
    document.addEventListener('click', (e) => {
      if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        setDrawer(false);
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) setDrawer(false);
    });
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

const NARROW_CHART_PX = 480;
const WIDE_CHART_FALLBACK_PX = 500;
const WIDE_LABEL_MAX_SHARE = 0.4;
const WIDE_LABEL_MIN_PX = 96;
const LABEL_CHAR_PX = 7.5;
const LABEL_FONT_PX = 12;
const LABEL_PAD_PX = 12;

let labelMeasureCtx = null;

function measureLabelPx(text, fontFamily) {
  if (!labelMeasureCtx) labelMeasureCtx = document.createElement('canvas').getContext('2d');
  labelMeasureCtx.font = `${LABEL_FONT_PX}px ${fontFamily}`;
  return labelMeasureCtx.measureText(text).width;
}

/** Trims a label to maxPx of rendered width, ending in an ellipsis only when it does not fit whole. */
function fitLabelPx(text, maxPx, fontFamily) {
  if (measureLabelPx(text, fontFamily) <= maxPx) return text;
  let end = text.length - 1;
  while (end > 1 && measureLabelPx(text.slice(0, end) + '…', fontFamily) > maxPx) end--;
  return text.slice(0, end) + '…';
}

/**
 * Pure-SVG Horizontal Stacked Bar Chart
 * items: [{ label, male, female, nb }]
 */
function renderStackedBarChart(containerId, items) {
  const el = document.getElementById(containerId);
  if (!el) return;
  if (el.dataset.summaryTarget) renderSexSummary(el.dataset.summaryTarget, items || []);
  if (!items || items.length === 0) {
    el.innerHTML = '<div class="empty-cell">No data available for chart.</div>';
    return;
  }

  const maxTotal = Math.max(1, ...items.map(i => (Number(i.male) + Number(i.female) + Number(i.nb))));
  const rowH = 30;
  const containerW = el.clientWidth;
  const narrow = containerW > 0 && containerW < NARROW_CHART_PX;
  const valW = narrow ? 44 : 70;
  const width = containerW > 0 ? containerW : WIDE_CHART_FALLBACK_PX;
  const fontFamily = getComputedStyle(el).fontFamily;
  const longestLabelPx = narrow ? 0 : Math.max(...items.map(i => measureLabelPx(String(i.label), fontFamily)));
  const wideLabelW = Math.round(Math.min(width * WIDE_LABEL_MAX_SHARE, Math.max(WIDE_LABEL_MIN_PX, longestLabelPx + LABEL_PAD_PX)));
  const labelW = narrow ? Math.round(containerW * 0.34) : wideLabelW;
  const barAreaW = narrow ? containerW - labelW - valW - 4 : width - labelW - valW;
  const maxLabelChars = Math.max(6, Math.floor((labelW - 6) / LABEL_CHAR_PX));
  const height = items.length * rowH + 10;
  const ink = cssVar('--ink', '#152230');
  const inkTotal = cssVar('--ink', '#0f3d5e');
  const track = cssVar('--chart-track', '#e9eff6');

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

    const shortLabel = narrow
      ? (item.label.length > maxLabelChars ? item.label.slice(0, maxLabelChars - 1) + '…' : item.label)
      : fitLabelPx(String(item.label), labelW - LABEL_PAD_PX, fontFamily);
    svg += `<text x="0" y="${y + 15}" font-size="12" fill="${ink}">${escapeHtml(shortLabel)}</text>`;
    svg += `<rect x="${labelW}" y="${y + 3}" width="${barAreaW}" height="16" rx="3" fill="${track}"/>`;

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
      svg += `<rect x="${curX}" y="${y + 3}" width="${nW.toFixed(1)}" height="16" fill="${SEX_COLORS.nb}" stroke="${ink}" stroke-width="1"><title>${escapeHtml(item.label)} — Non-Binary: ${fmtNum(n)}</title></rect>`;
    }
    const valX = narrow ? width - 2 : labelW + barAreaW + 8;
    svg += `<text x="${valX}" y="${y + 15}" font-size="12" font-weight="500" fill="${inkTotal}"${narrow ? ' text-anchor="end"' : ''}>${fmtNum(tot)}</text>`;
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
 * Compact sex split (share bar + figures) summed from the same items a stacked chart was drawn from.
 */
function renderSexSummary(containerId, items) {
  const el = document.getElementById(containerId);
  if (!el) return;
  const sum = (key) => items.reduce((acc, item) => acc + (Number(item[key]) || 0), 0);
  const m = sum('male');
  const f = sum('female');
  const n = sum('nb');
  const total = m + f + n;
  if (total <= 0) {
    el.innerHTML = '<div class="empty-cell">No counts recorded yet.</div>';
    return;
  }

  const pct = (v) => `${((v / total) * 100).toFixed(1)}%`;
  const segs = [
    { label: 'Male', val: m, color: SEX_COLORS.male, cls: '' },
    { label: 'Female', val: f, color: SEX_COLORS.female, cls: '' },
    { label: 'Non-Binary', val: n, color: SEX_COLORS.nb, cls: ' share-seg-nb' }
  ];
  const aria = segs.map(s => `${s.label} ${pct(s.val)}`).join(', ');

  el.innerHTML = `
    <div class="share-bar" role="img" aria-label="${escapeHtml(aria)}">
      ${segs.filter(s => s.val > 0).map(s => `<span class="share-seg${s.cls}" style="flex-grow:${s.val};background:${s.color}" title="${escapeHtml(`${s.label}: ${fmtNum(s.val)} (${pct(s.val)})`)}"></span>`).join('')}
    </div>
    <div class="mini-stats mini-stats-quad">
      ${segs.map(s => `<div><span>${s.label}</span><strong>${fmtNum(s.val)}</strong><small>${pct(s.val)}</small></div>`).join('')}
      <div><span>Top 10 Total</span><strong>${fmtNum(total)}</strong><small>across ${fmtNum(items.length)} barangays</small></div>
    </div>`;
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
    { label: 'Non-Binary', val: nb, color: SEX_COLORS.nb, outlined: true }
  ];
  const ink = cssVar('--ink', '#0b2d47');

  let offset = 0;
  let circles = '';
  segs.forEach(s => {
    const len = (s.val / total) * c;
    if (len > 0) {
      const dash = `stroke-dasharray="${len.toFixed(2)} ${(c - len).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}"`;
      if (s.outlined) {
        // Ink underlay drawn just before the arc: a 1px ink edge shows on each side of the light arc.
        circles += `<circle cx="95" cy="95" r="${r}" fill="none" stroke="${ink}" stroke-width="28" ${dash} aria-hidden="true"></circle>`;
      }
      circles += `<circle cx="95" cy="95" r="${r}" fill="none" stroke="${s.color}" stroke-width="26" ${dash}><title>${s.label}: ${fmtNum(s.val)} (${((s.val / total) * 100).toFixed(1)}%)</title></circle>`;
      offset += len;
    }
  });

  el.innerHTML = `
    <div>
      <svg width="190" height="190" viewBox="0 0 190 190" style="display:block;margin:0 auto;">
        <g transform="rotate(-90 95 95)">${circles}</g>
        <text x="95" y="90" text-anchor="middle" font-size="11" fill="${cssVar('--ink-2', '#475b70')}">TOTAL</text>
        <text x="95" y="111" text-anchor="middle" font-size="19" font-weight="400" fill="${ink}">${fmtNum(total)}</text>
      </svg>
      <div class="chart-legend">
        ${segs.map(s => `<span class="legend-item"><span class="legend-swatch" style="background:${s.color}"></span>${s.label}: <strong>${fmtNum(s.val)}</strong> (${((s.val / total) * 100).toFixed(1)}%)</span>`).join('')}
      </div>
    </div>
  `;
}

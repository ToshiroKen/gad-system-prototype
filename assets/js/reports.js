/**
 * Statistical Reports & Multi-Format Export Controller
 */
document.addEventListener('DOMContentLoaded', async () => {
  const params = new URLSearchParams(window.location.search);
  if (params.get('type')) {
    document.getElementById('repType').value = params.get('type');
  }

  await loadReportFilters();
  syncFilterVisibility();
  loadReportPreview();

  document.getElementById('repType').addEventListener('change', () => {
    syncFilterVisibility();
    loadReportPreview();
  });
  document.getElementById('reportFilterForm').addEventListener('submit', (e) => {
    e.preventDefault();
    loadReportPreview();
  });

  document.getElementById('exportXlsxBtn').addEventListener('click', () => {
    window.location.href = buildReportUrl('xlsx');
  });
  document.getElementById('exportCsvBtn').addEventListener('click', () => {
    window.location.href = buildReportUrl('csv');
  });
  document.getElementById('printReportBtn').addEventListener('click', () => {
    window.print();
  });
});

async function loadReportFilters() {
  try {
    const [meta, drrm] = await Promise.all([
      apiFetch('api/records.php?meta=1'),
      apiFetch('api/drrm.php')
    ]);
    document.getElementById('repCategory').innerHTML = '<option value="">All Categories (01A–09)</option>' +
      (meta.categories || []).map(c => `<option value="${escapeHtml(c.code)}">${escapeHtml(c.code)} — ${escapeHtml(c.name)}</option>`).join('');

    document.getElementById('repEvent').innerHTML = '<option value="0">All Recorded Events</option>' +
      (drrm.events || []).map(ev => `<option value="${ev.id}">${escapeHtml(ev.disaster_name)} (${escapeHtml(ev.disaster_date)})</option>`).join('');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function syncFilterVisibility() {
  const type = document.getElementById('repType').value;
  document.getElementById('repCategoryWrap').classList.toggle('hidden', type !== 'repository');
  document.getElementById('repEventWrap').classList.toggle('hidden', type !== 'drrm');
}

function buildReportUrl(format) {
  const qs = new URLSearchParams({
    type: document.getElementById('repType').value,
    year: document.getElementById('repYear').value,
    category: document.getElementById('repCategory').value,
    event_id: document.getElementById('repEvent').value,
    format
  });
  return `api/reports.php?${qs.toString()}`;
}

async function loadReportPreview() {
  try {
    const res = await apiFetch(buildReportUrl('json'));
    document.getElementById('repTitle').textContent = res.title;
    document.getElementById('repSubtitle').textContent = res.subtitle;
    document.getElementById('repMeta').textContent = `Generated: ${res.generated_at} | Rows: ${fmtNum(res.row_count)}`;

    const thead = document.getElementById('repThead');
    const tbody = document.getElementById('repTbody');

    thead.innerHTML = `<tr>${res.columns.map(c => `<th>${escapeHtml(c)}</th>`).join('')}</tr>`;
    if (!res.rows.length) {
      tbody.innerHTML = `<tr><td colspan="${res.columns.length}" class="empty-cell">No records found for the selected parameters.</td></tr>`;
      return;
    }

    tbody.innerHTML = res.rows.map(row => `
      <tr>${row.map(cell => `<td class="${typeof cell === 'number' ? 'num' : ''}">${typeof cell === 'number' ? fmtNum(cell) : escapeHtml(cell)}</td>`).join('')}</tr>
    `).join('');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

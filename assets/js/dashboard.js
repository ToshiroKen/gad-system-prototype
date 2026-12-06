/**
 * Dashboard Controller
 */
document.addEventListener('DOMContentLoaded', () => {
  const yearSel = document.getElementById('dashYearSelect');
  loadDashboard(yearSel ? yearSel.value : 2026);
  if (yearSel) {
    yearSel.addEventListener('change', () => loadDashboard(yearSel.value));
  }
});

async function loadDashboard(year) {
  try {
    const data = await apiFetch(`api/dashboard.php?year=${encodeURIComponent(year)}`);

    const yearSel = document.getElementById('dashYearSelect');
    if (yearSel && Array.isArray(data.available_years)) {
      const current = String(data.year);
      yearSel.innerHTML = data.available_years
        .map(y => `<option value="${y}" ${String(y) === current ? 'selected' : ''}>${y}</option>`)
        .join('');
    }

    const kpi = data.repository_kpi || {};
    const m = Number(kpi.total_male || 0);
    const f = Number(kpi.total_female || 0);
    const nb = Number(kpi.total_nb || 0);
    const gt = Number(kpi.grand_total || 0);

    document.getElementById('kpiGrandTotal').textContent = fmtNum(gt);
    document.getElementById('kpiRecordMeta').textContent = `${fmtNum(kpi.record_count)} records across ${fmtNum(kpi.barangay_coverage)}/40 barangays`;
    document.getElementById('kpiMale').textContent = fmtNum(m);
    document.getElementById('kpiFemale').textContent = fmtNum(f);
    document.getElementById('kpiNB').textContent = fmtNum(nb);

    const pct = (v) => (gt > 0 ? ((v / gt) * 100).toFixed(1) + '% share' : '0.0% share');
    document.getElementById('kpiMalePct').textContent = pct(m);
    document.getElementById('kpiFemalePct').textContent = pct(f);
    document.getElementById('kpiNBPct').textContent = pct(nb);

    // Category stacked chart
    const catItems = (data.category_breakdown || []).map(c => ({
      label: `${c.code} ${c.name}`,
      male: c.male_count,
      female: c.female_count,
      nb: c.non_binary_count
    }));
    renderStackedBarChart('categoryBarChart', catItems);

    // Overall sex donut
    renderSexDonutChart('sexDonutChart', m, f, nb);

    // Top 10 barangays
    const brgyItems = (data.top_barangays || []).map(b => ({
      label: b.label,
      male: b.male_count,
      female: b.female_count,
      nb: b.non_binary_count
    }));
    renderStackedBarChart('topBarangaysChart', brgyItems);

    // DRRM summary
    const drrm = data.drrm_summary || {};
    document.getElementById('drrmEventsCount').textContent = fmtNum(drrm.event_count);
    document.getElementById('drrmEvacTotal').textContent = fmtNum(drrm.evac_total);
    document.getElementById('drrmReliefTotal').textContent = fmtNum(drrm.relief_total);
    const evList = document.getElementById('dashDrrmEvents');
    evList.innerHTML = (drrm.recent_events || []).slice(0, 3).map(ev => `
      <div class="mini-list-item">
        <span><strong>${escapeHtml(ev.disaster_name)}</strong> <small class="muted-text">(${escapeHtml(ev.disaster_date)})</small></span>
        <span class="status-badge status-${escapeHtml(ev.status.toLowerCase().split(' ')[0])}">${fmtNum(ev.total_evacuees)} evacuees</span>
      </div>
    `).join('') || '<div class="muted-text">No DRRM events recorded yet.</div>';

    // Internal Office summary
    const io = data.internal_office_summary || {};
    document.getElementById('ioDeptCount').textContent = `${fmtNum(io.dept_count)} / 25`;
    document.getElementById('ioGrandTotal').textContent = fmtNum(io.grand_total);
    document.getElementById('ioSexSplit').textContent = `${fmtNum(io.male_count)} / ${fmtNum(io.female_count)} / ${fmtNum(io.non_binary_count)}`;

    // Recent uploads
    const tbody = document.getElementById('recentUploadsBody');
    const uploads = data.recent_uploads || [];
    tbody.innerHTML = uploads.length ? uploads.map(u => `
      <tr>
        <td><strong>${escapeHtml(u.file_name)}</strong></td>
        <td>${escapeHtml(u.module)}</td>
        <td><code>${escapeHtml(u.category_code || '')}</code></td>
        <td>${escapeHtml(u.calendar_year)}</td>
        <td>${fmtNum(u.valid_rows_imported)}</td>
        <td><span class="status-badge status-${escapeHtml(u.status)}">${escapeHtml(u.status)}</span></td>
        <td>${escapeHtml(u.uploader_name || 'System')}</td>
        <td>${escapeHtml(u.created_at)}</td>
      </tr>
    `).join('') : '<tr><td colspan="8" class="empty-cell">No uploads recorded yet.</td></tr>';
  } catch (err) {
    showToast(err.message, 'error');
  }
}

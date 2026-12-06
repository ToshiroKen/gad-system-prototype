/**
 * Separate Module: Internal Office Personnel Complement Controller (25 Departments)
 */
let ioRows = [];

document.addEventListener('DOMContentLoaded', () => {
  loadInternalOffice();

  document.getElementById('ioYearSelect').addEventListener('change', loadInternalOffice);
  document.getElementById('ioSectorFilter').addEventListener('change', loadInternalOffice);
  document.getElementById('ioSearchInput').addEventListener('input', renderIoTable);

  if (canEdit()) {
    initIoModal();
  }
});

async function loadInternalOffice() {
  const year = document.getElementById('ioYearSelect').value;
  const sector = document.getElementById('ioSectorFilter').value;

  try {
    const qs = new URLSearchParams({ year, sector });
    const res = await apiFetch(`api/internal_office.php?${qs.toString()}`);
    ioRows = res.rows || [];
    const t = res.totals || {};

    const secSel = document.getElementById('ioSectorFilter');
    if (secSel.options.length <= 1 && Array.isArray(res.sectors)) {
      secSel.innerHTML = '<option value="">All Sectors</option>' +
        res.sectors.map(s => `<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`).join('');
      secSel.value = sector;
    }

    const gt = Number(t.grand_total || 0);
    const m = Number(t.grand_male || 0);
    const f = Number(t.grand_female || 0);
    const nb = Number(t.grand_nb || 0);

    document.getElementById('ioKpiTotal').textContent = fmtNum(gt);
    document.getElementById('ioKpiMale').textContent = fmtNum(m);
    document.getElementById('ioKpiFemale').textContent = fmtNum(f);
    document.getElementById('ioKpiNB').textContent = fmtNum(nb);

    const pct = (v) => gt > 0 ? ((v / gt) * 100).toFixed(1) + '% of workforce' : '0.0%';
    document.getElementById('ioKpiMalePct').textContent = pct(m);
    document.getElementById('ioKpiFemalePct').textContent = pct(f);
    document.getElementById('ioKpiNBPct').textContent = pct(nb);

    renderStackedBarChart('ioEmploymentChart', [
      { label: 'Permanent', male: t.perm_male, female: t.perm_female, nb: t.perm_nb },
      { label: 'Co-Terminous', male: t.coterm_male, female: t.coterm_female, nb: t.coterm_nb },
      { label: 'Elective', male: t.elective_male, female: t.elective_female, nb: t.elective_nb },
      { label: 'Job Order (JO)', male: t.jo_male, female: t.jo_female, nb: t.jo_nb },
      { label: 'Contract of Service', male: t.cos_male, female: t.cos_female, nb: t.cos_nb }
    ]);

    const topDepts = [...ioRows]
      .sort((a, b) => Number(b.grand_total) - Number(a.grand_total))
      .slice(0, 8)
      .map(d => ({
        label: d.short_code ? `${d.short_code} — ${d.dept_name}` : d.dept_name,
        male: d.grand_male,
        female: d.grand_female,
        nb: d.grand_nb
      }));
    renderStackedBarChart('ioTopDeptsChart', topDepts);

    renderIoTable();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function renderIoTable() {
  const q = document.getElementById('ioSearchInput').value.trim().toLowerCase();
  const editable = canEdit();
  const tbody = document.getElementById('ioTableBody');

  const filtered = ioRows.filter(r =>
    !q || r.dept_name.toLowerCase().includes(q) || (r.short_code || '').toLowerCase().includes(q)
  );

  const triplet = (m, f, n) => `${m} / ${f} / ${n}`;
  tbody.innerHTML = filtered.length ? filtered.map(r => `
    <tr>
      <td>${r.dept_no}</td>
      <td><strong>${escapeHtml(r.dept_name)}</strong><br><small class="muted-text">${escapeHtml(r.sector)}</small></td>
      <td class="num">${triplet(r.perm_male, r.perm_female, r.perm_nb)}</td>
      <td class="num">${triplet(r.coterm_male, r.coterm_female, r.coterm_nb)}</td>
      <td class="num">${triplet(r.elective_male, r.elective_female, r.elective_nb)}</td>
      <td class="num">${triplet(r.jo_male, r.jo_female, r.jo_nb)}</td>
      <td class="num">${triplet(r.cos_male, r.cos_female, r.cos_nb)}</td>
      <td class="num"><strong>${triplet(r.grand_male, r.grand_female, r.grand_nb)}</strong></td>
      <td class="num"><strong>${fmtNum(r.grand_total)}</strong></td>
      ${editable ? `
        <td class="actions-col">
          <button type="button" class="btn btn-outline btn-sm" onclick='openIoModal(${JSON.stringify(r)})'>Edit</button>
        </td>
      ` : ''}
    </tr>
  `).join('') : `<tr><td colspan="${editable ? 10 : 9}" class="empty-cell">No matching departments.</td></tr>`;
}

function initIoModal() {
  const modal = document.getElementById('ioEditModal');
  const close = () => modal.classList.add('hidden');
  document.getElementById('closeIoModal').addEventListener('click', close);
  document.getElementById('cancelIoModal').addEventListener('click', close);

  const fields = [
    'perm_male', 'perm_female', 'perm_nb',
    'coterm_male', 'coterm_female', 'coterm_nb',
    'elective_male', 'elective_female', 'elective_nb',
    'jo_male', 'jo_female', 'jo_nb',
    'cos_male', 'cos_female', 'cos_nb'
  ];

  window.openIoModal = (r) => {
    document.getElementById('ioModalTitle').textContent = `Edit Staffing: ${r.dept_name}`;
    document.getElementById('ioDeptId').value = r.department_id;
    fields.forEach(f => {
      document.getElementById(`f_${f}`).value = r[f] ?? 0;
    });
    document.getElementById('ioRemarks').value = r.remarks || '';
    modal.classList.remove('hidden');
  };

  document.getElementById('ioEditForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      department_id: Number(document.getElementById('ioDeptId').value),
      calendar_year: Number(document.getElementById('ioYearSelect').value),
      reporting_period: 'Annual',
      remarks: document.getElementById('ioRemarks').value.trim()
    };
    fields.forEach(f => {
      payload[f] = Number(document.getElementById(`f_${f}`).value || 0);
    });

    try {
      const res = await apiFetch('api/internal_office.php', {
        method: 'POST',
        body: JSON.stringify(payload)
      });
      showToast(res.message, 'success');
      close();
      loadInternalOffice();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
}

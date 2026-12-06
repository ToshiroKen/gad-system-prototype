/**
 * Central GAD Repository Controller (Categories 01A-09)
 */
let repoMeta = { barangays: [], categories: [], subcategories: [] };
let currentPage = 1;

document.addEventListener('DOMContentLoaded', async () => {
  await loadRepoMeta();
  const params = new URLSearchParams(window.location.search);
  if (params.get('category')) {
    document.getElementById('filterCategory').value = params.get('category');
    syncFilterSubcategories();
  }
  loadRecords(1);

  document.getElementById('filterCategory').addEventListener('change', () => {
    syncFilterSubcategories();
    loadRecords(1);
  });
  document.getElementById('filterSubcategory').addEventListener('change', () => loadRecords(1));
  document.getElementById('filterBarangay').addEventListener('change', () => loadRecords(1));
  document.getElementById('filterYear').addEventListener('change', () => loadRecords(1));
  document.getElementById('repoFilterForm').addEventListener('submit', (e) => {
    e.preventDefault();
    loadRecords(1);
  });
  document.getElementById('resetFilterBtn').addEventListener('click', () => {
    document.getElementById('filterSearch').value = '';
    document.getElementById('filterCategory').value = '';
    syncFilterSubcategories();
    document.getElementById('filterBarangay').value = '';
    document.getElementById('filterYear').value = '2026';
    loadRecords(1);
  });

  if (canEdit()) {
    initRecordModal();
  }
});

async function loadRepoMeta() {
  try {
    const res = await apiFetch('api/records.php?meta=1');
    repoMeta = res;

    const catSel = document.getElementById('filterCategory');
    const brgySel = document.getElementById('filterBarangay');
    catSel.innerHTML = '<option value="">All Categories (01A–09)</option>' +
      repoMeta.categories.map(c => `<option value="${escapeHtml(c.code)}">${escapeHtml(c.code)} — ${escapeHtml(c.name)}</option>`).join('');
    brgySel.innerHTML = '<option value="">All 40 Barangays</option>' +
      repoMeta.barangays.map(b => `<option value="${b.id}">${escapeHtml(b.label)}</option>`).join('');

    syncFilterSubcategories();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function syncFilterSubcategories() {
  const catCode = document.getElementById('filterCategory').value;
  const subSel = document.getElementById('filterSubcategory');
  const cat = repoMeta.categories.find(c => c.code === catCode);
  const subs = cat ? repoMeta.subcategories.filter(s => s.category_id === cat.id) : repoMeta.subcategories;
  subSel.innerHTML = '<option value="">All Sub-Categories</option>' +
    subs.map(s => `<option value="${s.id}">${escapeHtml(s.name)}</option>`).join('');
}

async function loadRecords(page) {
  currentPage = page;
  const qs = new URLSearchParams({
    page: String(page),
    per_page: '25',
    q: document.getElementById('filterSearch').value.trim(),
    category: document.getElementById('filterCategory').value,
    subcategory_id: document.getElementById('filterSubcategory').value,
    barangay_id: document.getElementById('filterBarangay').value,
    year: document.getElementById('filterYear').value
  });

  try {
    const res = await apiFetch(`api/records.php?${qs.toString()}`);
    const s = res.summary || {};
    document.getElementById('sumRecords').textContent = fmtNum(s.total_records);
    document.getElementById('sumMale').textContent = fmtNum(s.male);
    document.getElementById('sumFemale').textContent = fmtNum(s.female);
    document.getElementById('sumNB').textContent = fmtNum(s.non_binary);
    document.getElementById('sumTotal').textContent = fmtNum(s.grand_total);

    const tbody = document.getElementById('repoTableBody');
    const editable = canEdit();
    if (!res.rows.length) {
      tbody.innerHTML = `<tr><td colspan="${editable ? 9 : 8}" class="empty-cell">No matching GAD records found.</td></tr>`;
    } else {
      tbody.innerHTML = res.rows.map(r => `
        <tr>
          <td><strong>${escapeHtml(r.calendar_year)}</strong> <small class="muted-text">${escapeHtml(r.reporting_period)}</small></td>
          <td>${escapeHtml(r.barangay_label)}</td>
          <td><code>${escapeHtml(r.category_code)}</code> ${escapeHtml(r.category_name)}</td>
          <td><div>${escapeHtml(r.subcategory_name)}</div><small class="muted-text">${escapeHtml(r.group_header)}</small></td>
          <td class="num">${r.sex_mode === 'female_only' ? '—' : fmtNum(r.male_count)}</td>
          <td class="num">${fmtNum(r.female_count)}</td>
          <td class="num">${r.sex_mode === 'female_only' ? '—' : fmtNum(r.non_binary_count)}</td>
          <td class="num"><strong>${fmtNum(r.total_count)}</strong></td>
          ${editable ? `
            <td class="actions-col">
              <button type="button" class="btn btn-outline btn-sm" onclick='openEditRecord(${JSON.stringify(r)})'>Edit</button>
              <button type="button" class="btn btn-danger-outline btn-sm" onclick="deleteRecord(${r.id})">Del</button>
            </td>
          ` : ''}
        </tr>
      `).join('');
    }

    const pg = res.pagination;
    const pgEl = document.getElementById('repoPagination');
    pgEl.innerHTML = `
      <span>Page ${pg.page} of ${pg.total_pages} (${fmtNum(pg.total_rows)} records)</span>
      <div class="btn-row">
        <button type="button" class="btn btn-outline btn-sm" ${pg.page <= 1 ? 'disabled' : ''} onclick="loadRecords(${pg.page - 1})">&laquo; Prev</button>
        <button type="button" class="btn btn-outline btn-sm" ${pg.page >= pg.total_pages ? 'disabled' : ''} onclick="loadRecords(${pg.page + 1})">Next &raquo;</button>
      </div>
    `;
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function initRecordModal() {
  const modal = document.getElementById('recordModal');
  const catSel = document.getElementById('recCategory');
  const subSel = document.getElementById('recSubcategory');
  const brgySel = document.getElementById('recBarangay');

  catSel.innerHTML = repoMeta.categories.map(c => `<option value="${c.id}">${escapeHtml(c.code)} — ${escapeHtml(c.name)}</option>`).join('');
  brgySel.innerHTML = repoMeta.barangays.map(b => `<option value="${b.id}">${escapeHtml(b.label)}</option>`).join('');

  const syncModalSubs = () => {
    const cid = Number(catSel.value);
    const subs = repoMeta.subcategories.filter(s => s.category_id === cid);
    subSel.innerHTML = subs.map(s => `<option value="${s.id}" data-mode="${s.sex_mode}">${escapeHtml(s.name)}</option>`).join('');
    applySexMode();
  };

  const applySexMode = () => {
    const opt = subSel.options[subSel.selectedIndex];
    const femaleOnly = opt && opt.dataset.mode === 'female_only';
    document.getElementById('recMale').disabled = femaleOnly;
    document.getElementById('recNB').disabled = femaleOnly;
    if (femaleOnly) {
      document.getElementById('recMale').value = 0;
      document.getElementById('recNB').value = 0;
    }
  };

  catSel.addEventListener('change', syncModalSubs);
  subSel.addEventListener('change', applySexMode);
  syncModalSubs();

  const closeModal = () => modal.classList.add('hidden');
  document.getElementById('addRecordBtn').addEventListener('click', () => {
    document.getElementById('recordModalTitle').textContent = 'Add / Update GAD Record';
    document.getElementById('recMale').value = 0;
    document.getElementById('recFemale').value = 0;
    document.getElementById('recNB').value = 0;
    document.getElementById('recRemarks').value = '';
    modal.classList.remove('hidden');
  });
  document.getElementById('closeRecordModal').addEventListener('click', closeModal);
  document.getElementById('cancelRecordModal').addEventListener('click', closeModal);

  window.openEditRecord = (r) => {
    document.getElementById('recordModalTitle').textContent = `Edit: ${r.barangay_label}`;
    const cat = repoMeta.categories.find(c => c.code === r.category_code);
    if (cat) {
      catSel.value = cat.id;
      syncModalSubs();
    }
    subSel.value = r.subcategory_id;
    applySexMode();
    brgySel.value = r.barangay_id;
    document.getElementById('recYear').value = r.calendar_year;
    document.getElementById('recPeriod').value = r.reporting_period;
    document.getElementById('recMale').value = r.male_count;
    document.getElementById('recFemale').value = r.female_count;
    document.getElementById('recNB').value = r.non_binary_count;
    document.getElementById('recRemarks').value = r.remarks || '';
    modal.classList.remove('hidden');
  };

  document.getElementById('recordForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const res = await apiFetch('api/records.php', {
        method: 'POST',
        body: JSON.stringify({
          barangay_id: Number(brgySel.value),
          subcategory_id: Number(subSel.value),
          calendar_year: Number(document.getElementById('recYear').value),
          reporting_period: document.getElementById('recPeriod').value,
          male_count: Number(document.getElementById('recMale').value),
          female_count: Number(document.getElementById('recFemale').value),
          non_binary_count: Number(document.getElementById('recNB').value),
          remarks: document.getElementById('recRemarks').value.trim()
        })
      });
      showToast(res.message, 'success');
      closeModal();
      loadRecords(currentPage);
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
}

async function deleteRecord(id) {
  if (!confirm('Delete this GAD repository record?')) return;
  try {
    await apiFetch(`api/records.php?id=${id}`, { method: 'DELETE' });
    showToast('Record deleted.', 'success');
    loadRecords(currentPage);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

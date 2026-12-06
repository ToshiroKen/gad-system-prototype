/**
 * Separate Module: DRRM Controller
 */
let drrmState = { events: [], selected_event: null, indicators: [], barangay_matrix: [] };

document.addEventListener('DOMContentLoaded', () => {
  loadDrrmData();

  document.getElementById('drrmEventSelect').addEventListener('change', (e) => {
    loadDrrmData(e.target.value);
  });
  document.getElementById('drrmBrgySearch').addEventListener('input', renderDrrmMatrix);
  document.getElementById('drrmOnlyAffected').addEventListener('change', renderDrrmMatrix);

  if (canEdit()) {
    initDrrmModals();
  }
});

async function loadDrrmData(eventId = '') {
  try {
    const url = eventId ? `api/drrm.php?event_id=${encodeURIComponent(eventId)}` : 'api/drrm.php';
    const data = await apiFetch(url);
    drrmState = data;

    const sel = document.getElementById('drrmEventSelect');
    const selectedId = data.selected_event ? String(data.selected_event.id) : '';
    sel.innerHTML = data.events.length
      ? data.events.map(ev => `<option value="${ev.id}" ${String(ev.id) === selectedId ? 'selected' : ''}>${escapeHtml(ev.disaster_name)} (${escapeHtml(ev.disaster_date)})</option>`).join('')
      : '<option value="">No DRRM events yet</option>';

    const ev = data.selected_event;
    const metaBar = document.getElementById('eventMetaBar');
    if (ev) {
      metaBar.innerHTML = `
        <span><strong>Type:</strong> ${escapeHtml(ev.disaster_type)}</span>
        <span><strong>Date:</strong> ${escapeHtml(ev.disaster_date)}</span>
        <span><strong>Alert Level:</strong> ${escapeHtml(ev.alert_level || 'N/A')}</span>
        <span><strong>Status:</strong> <span class="status-badge status-${escapeHtml(ev.status.toLowerCase().split(' ')[0])}">${escapeHtml(ev.status)}</span></span>
        <span><strong>Affected Barangays:</strong> ${fmtNum(ev.affected_barangays)} / 40</span>
      `;
      document.getElementById('drrmKpiTotal').textContent = fmtNum(ev.evac_total);
      document.getElementById('drrmKpiBrgys').textContent = `${fmtNum(ev.affected_barangays)} affected barangays`;
      document.getElementById('drrmKpiMale').textContent = fmtNum(ev.evac_male);
      document.getElementById('drrmKpiFemale').textContent = fmtNum(ev.evac_female);
      document.getElementById('drrmKpiNB').textContent = fmtNum(ev.evac_nb);
    } else {
      metaBar.innerHTML = '<span class="muted-text">Create a disaster event or upload Template 10 to begin.</span>';
    }

    const totals = data.indicator_totals || [];
    renderStackedBarChart('drrmIndicatorChart', totals.map(t => ({
      label: t.indicator_name,
      male: t.male_count,
      female: t.female_count,
      nb: t.non_binary_count
    })));

    document.getElementById('drrmIndicatorTotalsBody').innerHTML = totals.length ? totals.map(t => `
      <tr>
        <td><div>${escapeHtml(t.indicator_name)}</div><small class="muted-text">${escapeHtml(t.indicator_group)}</small></td>
        <td class="num">${fmtNum(t.male_count)}</td>
        <td class="num">${fmtNum(t.female_count)}</td>
        <td class="num">${fmtNum(t.non_binary_count)}</td>
        <td class="num"><strong>${fmtNum(t.total_count)}</strong></td>
      </tr>
    `).join('') : '<tr><td colspan="5" class="empty-cell">No DRRM indicator entries for this event.</td></tr>';

    renderDrrmMatrix();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function renderDrrmMatrix() {
  const q = document.getElementById('drrmBrgySearch').value.trim().toLowerCase();
  const onlyAff = document.getElementById('drrmOnlyAffected').checked;
  const editable = canEdit();
  const tbody = document.getElementById('drrmMatrixBody');

  const filtered = (drrmState.barangay_matrix || []).filter(b => {
    if (q && !b.barangay_label.toLowerCase().includes(q) && !(b.district || '').toLowerCase().includes(q)) return false;
    const hasData = Object.keys(b.indicators || {}).length > 0;
    if (onlyAff && !hasData) return false;
    return true;
  });

  const cellFmt = (ind) => ind ? `${fmtNum(ind.total)} <small class="muted-text">(${ind.male}/${ind.female}/${ind.nb})</small>` : '<span class="muted-text">—</span>';

  tbody.innerHTML = filtered.length ? filtered.map(b => {
    const inds = b.indicators || {};
    return `
      <tr>
        <td><strong>${escapeHtml(b.barangay_label)}</strong></td>
        <td>${escapeHtml(b.district || '')}</td>
        <td class="num">${cellFmt(inds['Total Evacuees'])}</td>
        <td class="num">${cellFmt(inds['Evacuated Children (0-17 yrs)'])}</td>
        <td class="num">${cellFmt(inds['Evacuated Senior Citizens (60+ yrs)'])}</td>
        <td class="num">${cellFmt(inds['Evacuated PWDs'])}</td>
        <td class="num">${cellFmt(inds['Food Pack Relief Recipients'])}</td>
        ${editable ? `
          <td class="actions-col">
            <button type="button" class="btn btn-outline btn-sm" onclick='openDrrmBrgyModal(${JSON.stringify(b)})'>Encode</button>
          </td>
        ` : ''}
      </tr>
    `;
  }).join('') : `<tr><td colspan="${editable ? 8 : 7}" class="empty-cell">No matching barangays.</td></tr>`;
}

function initDrrmModals() {
  const evModal = document.getElementById('drrmEventModal');
  const brgyModal = document.getElementById('drrmBrgyModal');

  const closeEv = () => evModal.classList.add('hidden');
  const closeBrgy = () => brgyModal.classList.add('hidden');

  document.getElementById('newEventBtn').addEventListener('click', () => {
    document.getElementById('drrmEventModalTitle').textContent = 'New Disaster Event';
    document.getElementById('evId').value = '0';
    document.getElementById('evName').value = '';
    document.getElementById('evAlert').value = '';
    document.getElementById('evRemarks').value = '';
    evModal.classList.remove('hidden');
  });

  document.getElementById('editEventBtn').addEventListener('click', () => {
    const ev = drrmState.selected_event;
    if (!ev) return;
    document.getElementById('drrmEventModalTitle').textContent = 'Edit Disaster Event';
    document.getElementById('evId').value = ev.id;
    document.getElementById('evName').value = ev.disaster_name;
    document.getElementById('evType').value = ev.disaster_type;
    document.getElementById('evDate').value = ev.disaster_date;
    document.getElementById('evAlert').value = ev.alert_level || '';
    document.getElementById('evStatus').value = ev.status;
    document.getElementById('evRemarks').value = ev.remarks || '';
    evModal.classList.remove('hidden');
  });

  document.getElementById('closeEventModal').addEventListener('click', closeEv);
  document.getElementById('cancelEventModal').addEventListener('click', closeEv);
  document.getElementById('closeBrgyModal').addEventListener('click', closeBrgy);
  document.getElementById('cancelBrgyModal').addEventListener('click', closeBrgy);

  document.getElementById('drrmEventForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const res = await apiFetch('api/drrm.php', {
        method: 'POST',
        body: JSON.stringify({
          action: 'save_event',
          id: Number(document.getElementById('evId').value),
          disaster_name: document.getElementById('evName').value.trim(),
          disaster_type: document.getElementById('evType').value,
          disaster_date: document.getElementById('evDate').value,
          alert_level: document.getElementById('evAlert').value.trim(),
          status: document.getElementById('evStatus').value,
          remarks: document.getElementById('evRemarks').value.trim()
        })
      });
      showToast(res.message, 'success');
      closeEv();
      loadDrrmData(res.event_id);
    } catch (err) {
      showToast(err.message, 'error');
    }
  });

  window.openDrrmBrgyModal = (b) => {
    if (!drrmState.selected_event) {
      showToast('Please create or select a disaster event first.', 'error');
      return;
    }
    document.getElementById('drrmBrgyModalTitle').textContent = `DRRM SADD Data: ${b.barangay_label}`;
    document.getElementById('drrmBrgyId').value = b.barangay_id;
    const rowsEl = document.getElementById('drrmModalRows');
    rowsEl.innerHTML = drrmState.indicators.map((ind, idx) => {
      const cur = (b.indicators && b.indicators[ind.name]) || { male: 0, female: 0, nb: 0 };
      return `
        <tr data-ind="${escapeHtml(ind.name)}">
          <td><strong>${escapeHtml(ind.name)}</strong><br><small class="muted-text">${escapeHtml(ind.group)}</small></td>
          <td><input type="number" min="0" class="form-control compact drrm-m" value="${cur.male}" data-idx="${idx}"></td>
          <td><input type="number" min="0" class="form-control compact drrm-f" value="${cur.female}" data-idx="${idx}"></td>
          <td><input type="number" min="0" class="form-control compact drrm-n" value="${cur.nb}" data-idx="${idx}"></td>
        </tr>
      `;
    }).join('');
    brgyModal.classList.remove('hidden');
  };

  document.getElementById('drrmBrgyForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const items = {};
    document.querySelectorAll('#drrmModalRows tr').forEach(tr => {
      const indName = tr.dataset.ind;
      items[indName] = {
        male: Number(tr.querySelector('.drrm-m').value || 0),
        female: Number(tr.querySelector('.drrm-f').value || 0),
        nb: Number(tr.querySelector('.drrm-n').value || 0)
      };
    });
    try {
      const res = await apiFetch('api/drrm.php', {
        method: 'POST',
        body: JSON.stringify({
          action: 'save_barangay_batch',
          event_id: Number(drrmState.selected_event.id),
          barangay_id: Number(document.getElementById('drrmBrgyId').value),
          items
        })
      });
      showToast(res.message, 'success');
      closeBrgy();
      loadDrrmData(drrmState.selected_event.id);
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
}

/**
 * Standardized Excel / CSV Upload & Validation Controller
 */
document.addEventListener('DOMContentLoaded', () => {
  loadUploadMeta();

  const tplSelect = document.getElementById('uploadTemplate');
  const fileInput = document.getElementById('uploadFile');
  const validateBtn = document.getElementById('validateBtn');
  const commitBtn = document.getElementById('commitBtn');
  const dropzone = document.getElementById('uploadDropzone');

  tplSelect.addEventListener('change', () => {
    const isDrrm = tplSelect.value === '10';
    document.getElementById('drrmMetaFields').classList.toggle('hidden', !isDrrm);
    commitBtn.disabled = true;
  });

  fileInput.addEventListener('change', () => {
    const f = fileInput.files[0];
    document.getElementById('selectedFileName').textContent = f ? `Selected: ${f.name} (${Math.round(f.size / 1024)} KB)` : 'No file selected';
    commitBtn.disabled = true;
  });

  ['dragenter', 'dragover'].forEach(ev => {
    dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.add('dragover'); });
  });
  ['dragleave', 'drop'].forEach(ev => {
    dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.remove('dragover'); });
  });
  dropzone.addEventListener('drop', (e) => {
    if (e.dataTransfer.files.length) {
      fileInput.files = e.dataTransfer.files;
      fileInput.dispatchEvent(new Event('change'));
    }
  });

  validateBtn.addEventListener('click', () => submitUpload('validate'));
  commitBtn.addEventListener('click', () => submitUpload('commit'));
});

async function loadUploadMeta() {
  try {
    const res = await apiFetch('api/upload.php');
    const tplSelect = document.getElementById('uploadTemplate');
    const params = new URLSearchParams(window.location.search);
    const preselect = params.get('template') || '06';

    tplSelect.innerHTML = res.templates.map(t =>
      `<option value="${escapeHtml(t.code)}" ${t.code === preselect ? 'selected' : ''}>${escapeHtml(t.title)}</option>`
    ).join('');
    document.getElementById('drrmMetaFields').classList.toggle('hidden', tplSelect.value !== '10');

    const dlGrid = document.getElementById('templateDownloadGrid');
    dlGrid.innerHTML = res.templates.map(t => `
      <div class="template-item">
        <div>
          <strong>${escapeHtml(t.title)}</strong>
          <span>Module: ${escapeHtml(t.module)} &bull; Sheet: ${escapeHtml(t.sheet_name)}</span>
        </div>
        <a href="api/upload.php?action=download_template&code=${encodeURIComponent(t.code)}" class="btn btn-outline btn-sm">Download .xlsx</a>
      </div>
    `).join('');

    const tbody = document.getElementById('uploadHistoryBody');
    tbody.innerHTML = res.batches.length ? res.batches.map(b => `
      <tr>
        <td>#${b.id}</td>
        <td><strong>${escapeHtml(b.file_name)}</strong></td>
        <td>${escapeHtml(b.module)}</td>
        <td><code>${escapeHtml(b.category_code || '')}</code></td>
        <td>${escapeHtml(b.calendar_year)} / ${escapeHtml(b.reporting_period)}</td>
        <td class="num">${fmtNum(b.total_rows_read)}</td>
        <td class="num">${fmtNum(b.valid_rows_imported)}</td>
        <td class="num">${fmtNum(b.error_count)}</td>
        <td><span class="status-badge status-${escapeHtml(b.status)}">${escapeHtml(b.status)}</span></td>
        <td>${escapeHtml(b.uploader_name || 'System')}</td>
        <td>${escapeHtml(b.created_at)}</td>
      </tr>
    `).join('') : '<tr><td colspan="11" class="empty-cell">No uploads yet.</td></tr>';
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function submitUpload(mode) {
  const fileInput = document.getElementById('uploadFile');
  if (!fileInput.files.length) {
    showToast('Please choose an .xlsx or .csv file first.', 'error');
    return;
  }

  const fd = new FormData(document.getElementById('uploadForm'));
  fd.append('mode', mode);

  const validateBtn = document.getElementById('validateBtn');
  const commitBtn = document.getElementById('commitBtn');
  validateBtn.disabled = true;
  commitBtn.disabled = true;

  try {
    const res = await apiFetch('api/upload.php', { method: 'POST', body: fd });
    const card = document.getElementById('validationResultCard');
    card.classList.remove('hidden');

    if (mode === 'validate') {
      document.getElementById('validationSummaryText').textContent =
        `File: ${res.file_name} | Rows Read: ${res.rows_read} | Parsed Entries: ${res.parsed_entries} | Errors: ${res.error_count}`;

      const badge = document.getElementById('validationBadge');
      badge.textContent = res.ready_to_commit ? 'PASSED VALIDATION' : 'FAILED VALIDATION';
      badge.className = `status-badge ${res.ready_to_commit ? 'status-imported' : 'status-rejected'}`;

      const errWrap = document.getElementById('validationErrorsWrap');
      const errBody = document.getElementById('validationErrorsBody');
      if (res.errors && res.errors.length) {
        errWrap.classList.remove('hidden');
        errBody.innerHTML = res.errors.map(er => `
          <tr><td>Row ${er.row}</td><td><code>${escapeHtml(er.column)}</code></td><td>${escapeHtml(er.message)}</td></tr>
        `).join('');
      } else {
        errWrap.classList.add('hidden');
      }

      const prevWrap = document.getElementById('validationPreviewWrap');
      const prevBody = document.getElementById('validationPreviewBody');
      if (res.preview && res.preview.length) {
        prevWrap.classList.remove('hidden');
        prevBody.innerHTML = res.preview.map(p => `
          <tr>
            <td>${escapeHtml(p.label)}</td>
            <td class="num">${fmtNum(p.male)}</td>
            <td class="num">${fmtNum(p.female)}</td>
            <td class="num">${fmtNum(p.nb)}</td>
            <td class="num"><strong>${fmtNum(p.male + p.female + p.nb)}</strong></td>
          </tr>
        `).join('');
      } else {
        prevWrap.classList.add('hidden');
      }

      commitBtn.disabled = !res.ready_to_commit;
      showToast(res.ready_to_commit ? 'Validation passed! You may now commit to the repository.' : 'Validation found errors. Review the table below.', res.ready_to_commit ? 'success' : 'error');
    } else {
      showToast(res.message, 'success');
      await loadUploadMeta();
    }
  } catch (err) {
    showToast(err.message, 'error');
    if (err.payload && err.payload.errors) {
      const card = document.getElementById('validationResultCard');
      card.classList.remove('hidden');
      document.getElementById('validationErrorsWrap').classList.remove('hidden');
      document.getElementById('validationErrorsBody').innerHTML = err.payload.errors.map(er => `
        <tr><td>Row ${er.row}</td><td><code>${escapeHtml(er.column)}</code></td><td>${escapeHtml(er.message)}</td></tr>
      `).join('');
    }
    await loadUploadMeta();
  } finally {
    validateBtn.disabled = false;
  }
}

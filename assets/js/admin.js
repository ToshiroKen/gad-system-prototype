/**
 * Admin, User Management, Backup & Recovery Controller
 */
document.addEventListener('DOMContentLoaded', () => {
  loadAdminData();
  initUserModal();
  initCleanupModal();

  document.getElementById('restoreForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fileInput = document.getElementById('backupFile');
    if (!fileInput.files.length) {
      showToast('Please select a JSON backup file.', 'error');
      return;
    }
    if (!confirm('Restore records from this JSON backup snapshot? Matching keys will be updated.')) return;

    const fd = new FormData();
    fd.append('backup_file', fileInput.files[0]);
    try {
      const res = await apiFetch('api/backup.php', { method: 'POST', body: fd });
      showToast(res.message, 'success');
      fileInput.value = '';
      loadAdminData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
});

async function loadAdminData() {
  try {
    const [uRes, bRes] = await Promise.all([
      apiFetch('api/users.php'),
      apiFetch('api/backup.php')
    ]);

    const st = bRes.stats || {};
    document.getElementById('statRepo').textContent = fmtNum(st.gad_records);
    document.getElementById('statDrrm').textContent = `${fmtNum(st.drrm_events)} / ${fmtNum(st.drrm_records)}`;
    document.getElementById('statIo').textContent = fmtNum(st.internal_office_records);
    document.getElementById('statBatches').textContent = fmtNum(st.upload_batches);

    const uBody = document.getElementById('usersTableBody');
    uBody.innerHTML = (uRes.users || []).map(u => `
      <tr>
        <td><strong>${escapeHtml(u.username)}</strong></td>
        <td><div>${escapeHtml(u.full_name)}</div><small class="muted-text">${escapeHtml(u.office_position)}</small></td>
        <td>
          <select class="form-control compact" onchange="changeUserRole(${u.id}, this.value)">
            <option value="admin" ${u.role === 'admin' ? 'selected' : ''}>admin</option>
            <option value="staff" ${u.role === 'staff' ? 'selected' : ''}>staff</option>
            <option value="viewer" ${u.role === 'viewer' ? 'selected' : ''}>viewer</option>
          </select>
        </td>
        <td><span class="status-badge ${Number(u.is_active) === 1 ? 'status-active' : 'status-inactive'}">${Number(u.is_active) === 1 ? 'Active' : 'Disabled'}</span></td>
        <td>${escapeHtml(u.last_login_at || 'Never')}</td>
        <td class="actions-col">
          <button type="button" class="btn btn-outline btn-sm" onclick="toggleUserStatus(${u.id})">${Number(u.is_active) === 1 ? 'Disable' : 'Enable'}</button>
        </td>
      </tr>
    `).join('');

    const aBody = document.getElementById('auditLogsBody');
    aBody.innerHTML = (bRes.logs || []).map(l => `
      <tr>
        <td>${escapeHtml(l.created_at)}</td>
        <td><strong>${escapeHtml(l.username || 'system')}</strong></td>
        <td><code>${escapeHtml(l.action)}</code></td>
        <td>${escapeHtml(l.module)}</td>
        <td>${escapeHtml(l.details)}</td>
        <td>${escapeHtml(l.ip_address || '')}</td>
      </tr>
    `).join('') || '<tr><td colspan="6" class="empty-cell">No audit logs recorded.</td></tr>';
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function initUserModal() {
  const modal = document.getElementById('userModal');
  const close = () => modal.classList.add('hidden');
  document.getElementById('newUserBtn').addEventListener('click', () => modal.classList.remove('hidden'));
  document.getElementById('closeUserModal').addEventListener('click', close);
  document.getElementById('cancelUserModal').addEventListener('click', close);

  document.getElementById('userForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      const res = await apiFetch('api/users.php', {
        method: 'POST',
        body: JSON.stringify({
          action: 'create',
          username: document.getElementById('uUsername').value.trim(),
          role: document.getElementById('uRole').value,
          full_name: document.getElementById('uFullName').value.trim(),
          office_position: document.getElementById('uPosition').value.trim() || 'GAD Staff',
          email: document.getElementById('uEmail').value.trim(),
          password: document.getElementById('uPassword').value
        })
      });
      showToast(res.message, 'success');
      document.getElementById('userForm').reset();
      close();
      loadAdminData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
}

async function toggleUserStatus(userId) {
  try {
    const res = await apiFetch('api/users.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'toggle_active', user_id: userId })
    });
    showToast(res.message, 'success');
    loadAdminData();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function changeUserRole(userId, role) {
  try {
    const res = await apiFetch('api/users.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'update_role', user_id: userId, role })
    });
    showToast(res.message, 'success');
    loadAdminData();
  } catch (err) {
    showToast(err.message, 'error');
    loadAdminData();
  }
}

function initCleanupModal() {
  const modal = document.getElementById('cleanupModal');
  const openBtn = document.getElementById('openCleanupBtn');
  if (!modal || !openBtn) return;

  const close = () => modal.classList.add('hidden');
  openBtn.addEventListener('click', () => {
    document.getElementById('cleanupForm').reset();
    modal.classList.remove('hidden');
  });
  document.getElementById('closeCleanupModal').addEventListener('click', close);
  document.getElementById('cancelCleanupModal').addEventListener('click', close);

  document.getElementById('cleanupForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const phrase = document.getElementById('cleanupConfirmInput').value.trim();
    const removeDemo = document.getElementById('removeDemoUsers').checked;
    try {
      const res = await apiFetch('api/backup.php', {
        method: 'POST',
        body: JSON.stringify({
          action: 'cleanup_sample_data',
          confirm_phrase: phrase,
          remove_demo_users: removeDemo
        })
      });
      showToast(res.message, 'success');
      close();
      loadAdminData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  });
}

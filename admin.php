<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin'], false);
$demoLocked = demo_locked();
$lockAttrs = $demoLocked ? ' disabled aria-disabled="true" title="' . e(DEMO_LOCK_LABEL) . '"' : '';
render_layout_start('Administration, Access Control & Backups', 'admin', $user);
?>

<section class="kpi-grid">
  <article class="kpi-card accent-navy">
    <div class="kpi-label">Repository Records</div>
    <div class="kpi-value" id="statRepo">—</div>
    <div class="kpi-sub">Categories 01A–09</div>
  </article>
  <article class="kpi-card accent-blue">
    <div class="kpi-label">DRRM Events / Rows</div>
    <div class="kpi-value" id="statDrrm">—</div>
    <div class="kpi-sub">Disaster SADD Module</div>
  </article>
  <article class="kpi-card accent-teal">
    <div class="kpi-label">Internal Office Rows</div>
    <div class="kpi-value" id="statIo">—</div>
    <div class="kpi-sub">25 City Departments</div>
  </article>
  <article class="kpi-card accent-rose">
    <div class="kpi-label">Upload Batches</div>
    <div class="kpi-value" id="statBatches">—</div>
    <div class="kpi-sub">Excel/CSV Import Logs</div>
  </article>
</section>

<section class="grid-2">
  <!-- User Access Management -->
  <article class="card card-wide">
    <div class="card-header">
      <div>
        <h3>User Accounts &amp; Role-Based Access Control</h3>
        <p class="card-sub">Enforces personal accounts &amp; confidentiality (RA 10173 / Risk R7)</p>
      </div>
      <div class="btn-row">
        <?php if ($demoLocked): ?><span class="lock-note"><?= e(DEMO_LOCK_LABEL) ?></span><?php endif; ?>
        <button type="button" id="newUserBtn" class="btn btn-primary btn-sm"<?= $lockAttrs ?>>+ Create User</button>
      </div>
    </div>
    <div class="table-wrap">
      <table class="data-table compact-table">
        <thead>
          <tr>
            <th>Username</th>
            <th>Full Name</th>
            <th>Role</th>
            <th>Status</th>
            <th>Last Login</th>
            <th class="actions-col">Actions</th>
          </tr>
        </thead>
        <tbody id="usersTableBody">
          <tr><td colspan="6" class="empty-cell">Loading users...</td></tr>
        </tbody>
      </table>
    </div>
  </article>

  <!-- Data Backup & Recovery -->
  <article class="card card-wide">
    <div class="card-header">
      <div>
        <h3>Database Backup &amp; Recovery (WBS 5.1.6)</h3>
        <p class="card-sub">Download point-in-time backups of the repository (<?= e(db_label()) ?>) or restore from a JSON snapshot</p>
      </div>
    </div>

    <div class="stack-form">
      <div class="backup-box">
        <strong>1. Download Full System Backup</strong>
        <p class="muted-text">Export all GAD Repository, DRRM, Internal Office, and audit tables.</p>
        <div class="btn-row">
          <a href="api/backup.php?action=download_sql" class="btn btn-primary btn-sm">Download SQL Dump (.sql)</a>
          <a href="api/backup.php?action=download_json" class="btn btn-outline btn-sm">Download JSON Snapshot (.json)</a>
        </div>
      </div>

      <form id="restoreForm" class="backup-box">
        <strong>2. Restore from JSON Snapshot</strong>
        <p class="muted-text">Safely restores records via transactional upsert.</p>
        <div class="btn-row">
          <input type="file" id="backupFile" name="backup_file" accept=".json" required>
          <button type="submit" id="restoreSubmitBtn" class="btn btn-outline btn-sm"<?= $lockAttrs ?>>Restore Backup</button>
          <?php if ($demoLocked): ?><span class="lock-note"><?= e(DEMO_LOCK_LABEL) ?></span><?php endif; ?>
        </div>
      </form>

      <div class="backup-box danger-box">
        <strong>3. Production Handover — Sample Data Cleanup</strong>
        <p class="muted-text">
          Clears all prototype/sample GAD Repository, DRRM, Internal Office, and Upload Batch rows while
          <strong>preserving</strong> all 40 Barangays, 25 Departments, GAD Categories, and Admin account.
          Download a backup first if needed.
        </p>
        <div class="btn-row">
          <button type="button" id="openCleanupBtn" class="btn btn-danger-outline btn-sm"<?= $lockAttrs ?>>Clean Up Sample Data for Handover</button>
          <?php if ($demoLocked): ?><span class="lock-note"><?= e(DEMO_LOCK_LABEL) ?></span><?php endif; ?>
        </div>
      </div>
    </div>
  </article>
</section>

<!-- Security & Activity Audit Log -->
<section class="card">
  <div class="card-header">
    <div>
      <h3>Security &amp; Activity Audit Trail</h3>
      <p class="card-sub">Latest 60 authentication, upload, edit, export, and backup events</p>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table compact-table">
      <thead>
        <tr>
          <th>Timestamp</th>
          <th>User</th>
          <th>Action</th>
          <th>Module</th>
          <th>Details</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody id="auditLogsBody">
        <tr><td colspan="6" class="empty-cell">Loading audit trail...</td></tr>
      </tbody>
    </table>
  </div>
</section>

<!-- Create User Modal -->
<div class="modal-backdrop hidden" id="userModal" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div class="modal-header">
      <h3>Create System User</h3>
      <button type="button" class="icon-btn" id="closeUserModal">&times;</button>
    </div>
    <form id="userForm" class="stack-form">
      <div class="grid-2">
        <div class="form-group">
          <label for="uUsername">Username *</label>
          <input type="text" id="uUsername" required placeholder="e.g., jdelacruz">
        </div>
        <div class="form-group">
          <label for="uRole">Role *</label>
          <select id="uRole" required>
            <option value="staff">GAD Staff (Upload &amp; Edit)</option>
            <option value="viewer">Viewer (Read-Only &amp; Export)</option>
            <option value="admin">Administrator (Full Access)</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="uFullName">Full Name *</label>
        <input type="text" id="uFullName" required placeholder="Juan Dela Cruz">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label for="uPosition">Office / Position</label>
          <input type="text" id="uPosition" placeholder="GAD Section Staff">
        </div>
        <div class="form-group">
          <label for="uEmail">Email</label>
          <input type="email" id="uEmail" placeholder="user@legazpi.gov.ph">
        </div>
      </div>
      <div class="form-group">
        <label for="uPassword">Initial Password (min 8 chars) *</label>
        <input type="password" id="uPassword" minlength="8" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" id="cancelUserModal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create User</button>
      </div>
    </form>
  </div>
</div>

<!-- Sample Data Cleanup Modal -->
<div class="modal-backdrop hidden" id="cleanupModal" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div class="modal-header">
      <h3>Confirm Sample Data Cleanup</h3>
      <button type="button" class="icon-btn" id="closeCleanupModal">&times;</button>
    </div>
    <form id="cleanupForm" class="stack-form">
      <div class="alert alert-danger">
        <strong>Warning:</strong> This permanently removes all sample/test records in <code>gad_records</code>,
        <code>drrm_events</code>, <code>drrm_records</code>, <code>internal_office_records</code>, and <code>upload_batches</code>.
        Reference tables (40 barangays, 25 departments, categories) and your admin account remain intact.
      </div>
      <label class="checkbox-inline">
        <input type="checkbox" id="removeDemoUsers"> Also remove demo accounts (<code>staff</code> &amp; <code>viewer</code>)
      </label>
      <div class="form-group">
        <label for="cleanupConfirmInput">Type <code>CLEANUP</code> to confirm *</label>
        <input type="text" id="cleanupConfirmInput" required placeholder="CLEANUP" autocomplete="off">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" id="cancelCleanupModal">Cancel</button>
        <button type="submit" class="btn btn-danger-outline">Execute Handover Cleanup</button>
      </div>
    </form>
  </div>
</div>

<?php
render_layout_end(['assets/js/admin.js']);

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login(false);
$canEdit = in_array($user['role'], ['admin', 'staff'], true);
render_layout_start('Internal Office Module — City Hall Personnel Complement', 'internal_office', $user);
?>

<section class="toolbar-card no-print">
  <div class="toolbar-left">
    <span class="pill-info badge-internal">Separate Module: Template 01.1 (CHRMO / City Departments)</span>
    <span class="muted-text">Sex-Disaggregated Workforce Complement Across All 25 Legazpi City Government Offices</span>
  </div>
  <div class="toolbar-right">
    <select id="ioYearSelect" class="form-control compact" aria-label="Calendar Year">
      <option value="2026">2026</option>
      <option value="2025">2025</option>
    </select>
    <?php if ($canEdit): ?>
      <a href="upload.php?template=01.1" class="btn btn-outline btn-sm">Upload 01.1_Internal_Office.xlsx</a>
    <?php endif; ?>
    <a href="reports.php?type=internal_office" class="btn btn-primary btn-sm">Export Office Report</a>
  </div>
</section>

<!-- Internal Office KPIs -->
<section class="kpi-grid">
  <article class="kpi-card accent-navy">
    <div class="kpi-label">City Hall Grand Total</div>
    <div class="kpi-value" id="ioKpiTotal">0</div>
    <div class="kpi-sub">Across 25 City Departments</div>
  </article>
  <article class="kpi-card accent-blue">
    <div class="kpi-label">Male Personnel</div>
    <div class="kpi-value" id="ioKpiMale">0</div>
    <div class="kpi-sub" id="ioKpiMalePct">0%</div>
  </article>
  <article class="kpi-card accent-rose">
    <div class="kpi-label">Female Personnel</div>
    <div class="kpi-value" id="ioKpiFemale">0</div>
    <div class="kpi-sub" id="ioKpiFemalePct">0%</div>
  </article>
  <article class="kpi-card accent-teal">
    <div class="kpi-label">Non-Binary Personnel</div>
    <div class="kpi-value" id="ioKpiNB">0</div>
    <div class="kpi-sub" id="ioKpiNBPct">0%</div>
  </article>
</section>

<!-- Employment Type Chart -->
<section class="grid-2">
  <article class="card">
    <div class="card-header">
      <div>
        <h3>Workforce by Employment Status &amp; Sex</h3>
        <p class="card-sub">Permanent, Co-Terminous, Elective, Job Order, and Contract of Service</p>
      </div>
    </div>
    <div id="ioEmploymentChart" class="chart-box"></div>
  </article>

  <article class="card">
    <div class="card-header">
      <div>
        <h3>Top Offices by Headcount &amp; Gender Share</h3>
        <p class="card-sub">Largest City Government offices disaggregated by sex</p>
      </div>
    </div>
    <div id="ioTopDeptsChart" class="chart-box"></div>
  </article>
</section>

<!-- 25 Departments Full Table -->
<section class="card">
  <div class="card-header">
    <div>
      <h3>Personnel Complement by Department / Office (25 Offices)</h3>
      <p class="card-sub">Matches standardized sheet <code>01.1_Personnel_Complement_Internal_Office_by_Department.xlsx</code></p>
    </div>
    <div class="btn-row">
      <select id="ioSectorFilter" class="form-control compact">
        <option value="">All Sectors</option>
      </select>
      <input type="search" id="ioSearchInput" class="form-control compact" placeholder="Search department...">
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table compact-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Department / Office</th>
          <th class="num">Permanent<br><small>(M / F / NB)</small></th>
          <th class="num">Co-Term<br><small>(M / F / NB)</small></th>
          <th class="num">Elective<br><small>(M / F / NB)</small></th>
          <th class="num">Job Order<br><small>(M / F / NB)</small></th>
          <th class="num">COS<br><small>(M / F / NB)</small></th>
          <th class="num">Total M / F / NB</th>
          <th class="num">Grand Total</th>
          <?php if ($canEdit): ?><th class="actions-col">Edit</th><?php endif; ?>
        </tr>
      </thead>
      <tbody id="ioTableBody">
        <tr><td colspan="<?= $canEdit ? 10 : 9 ?>" class="empty-cell">Loading departments...</td></tr>
      </tbody>
    </table>
  </div>
</section>

<?php if ($canEdit): ?>
<div class="modal-backdrop hidden" id="ioEditModal" role="dialog" aria-modal="true">
  <div class="modal-card modal-lg">
    <div class="modal-header">
      <h3 id="ioModalTitle">Update Department Personnel Complement</h3>
      <button type="button" class="icon-btn" id="closeIoModal">&times;</button>
    </div>
    <form id="ioEditForm" class="stack-form">
      <input type="hidden" id="ioDeptId">
      <div class="table-wrap">
        <table class="data-table compact-table">
          <thead>
            <tr>
              <th>Employment Classification</th>
              <th>Male</th>
              <th>Female</th>
              <th>Non-Binary</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Permanent Employees</strong></td>
              <td><input type="number" min="0" id="f_perm_male" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_perm_female" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_perm_nb" class="form-control compact" required></td>
            </tr>
            <tr>
              <td><strong>Co-Terminous Employees</strong></td>
              <td><input type="number" min="0" id="f_coterm_male" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_coterm_female" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_coterm_nb" class="form-control compact" required></td>
            </tr>
            <tr>
              <td><strong>Elective Officials</strong></td>
              <td><input type="number" min="0" id="f_elective_male" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_elective_female" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_elective_nb" class="form-control compact" required></td>
            </tr>
            <tr>
              <td><strong>Job Order (JO) Employees</strong></td>
              <td><input type="number" min="0" id="f_jo_male" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_jo_female" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_jo_nb" class="form-control compact" required></td>
            </tr>
            <tr>
              <td><strong>Contract of Service (COS) Workers</strong></td>
              <td><input type="number" min="0" id="f_cos_male" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_cos_female" class="form-control compact" required></td>
              <td><input type="number" min="0" id="f_cos_nb" class="form-control compact" required></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="form-group">
        <label for="ioRemarks">Remarks</label>
        <input type="text" id="ioRemarks" maxlength="255" placeholder="Optional HRMO note">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" id="cancelIoModal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Department Complement</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
render_layout_end(['assets/js/internal_office.js']);

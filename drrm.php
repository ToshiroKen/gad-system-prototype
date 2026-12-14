<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login(false);
$canEdit = in_array($user['role'], ['admin', 'staff'], true);
render_layout_start('DRRM Module — Disaster Risk Reduction & Management', 'drrm', $user);
?>

<section class="toolbar-card no-print">
  <div class="toolbar-left">
    <span class="pill-info badge-drrm">Separate Module: Category 10 (CDRRMO / CSWDO)</span>
    <span class="muted-text">Sex- &amp; Age-Disaggregated Evacuation (SADD) and Relief Aid by Household Head Sex</span>
  </div>
  <div class="toolbar-right">
    <?php if ($canEdit): ?>
      <button type="button" id="newEventBtn" class="btn btn-primary btn-sm">+ New Disaster Event</button>
      <a href="upload.php?template=10" class="btn btn-outline btn-sm">Upload 10_DRRM.xlsx</a>
    <?php endif; ?>
    <a href="reports.php?type=drrm" class="btn btn-outline btn-sm">DRRM Reports</a>
  </div>
</section>

<!-- Event Selector & Details -->
<section class="card card-dark">
  <div class="card-header">
    <div>
      <h3>Active Disaster / Hazard Event</h3>
      <p class="card-sub">Select a recorded typhoon, volcanic alert (Mt. Mayon), flood, or drill</p>
    </div>
    <div class="btn-row">
      <select id="drrmEventSelect" class="form-control compact" aria-label="Select disaster event"></select>
      <?php if ($canEdit): ?>
        <button type="button" id="editEventBtn" class="btn btn-outline btn-sm">Edit Event</button>
      <?php endif; ?>
    </div>
  </div>
  <div id="eventMetaBar" class="event-meta-bar"></div>
</section>

<!-- DRRM Event KPIs -->
<section class="kpi-grid">
  <article class="kpi-card accent-navy">
    <div class="kpi-label">Total Evacuees</div>
    <div class="kpi-value" id="drrmKpiTotal">0</div>
    <div class="kpi-sub" id="drrmKpiBrgys">0 affected barangays</div>
  </article>
  <article class="kpi-card accent-blue">
    <div class="kpi-label">Evacuated Male</div>
    <div class="kpi-value" id="drrmKpiMale">0</div>
    <div class="kpi-sub">SADD Male count</div>
  </article>
  <article class="kpi-card accent-rose">
    <div class="kpi-label">Evacuated Female</div>
    <div class="kpi-value" id="drrmKpiFemale">0</div>
    <div class="kpi-sub">SADD Female count</div>
  </article>
  <article class="kpi-card accent-teal">
    <div class="kpi-label">Evacuated Non-Binary</div>
    <div class="kpi-value" id="drrmKpiNB">0</div>
    <div class="kpi-sub">SADD Non-Binary count</div>
  </article>
</section>

<!-- Indicator Breakdown Chart & Table -->
<section class="grid-2 grid-hug">
  <article class="card">
    <div class="card-header">
      <div>
        <h3>SADD Indicators &amp; Relief Breakdown</h3>
        <p class="card-sub">Evacuation age/vulnerability cohorts &amp; relief recipients by HH head sex</p>
      </div>
    </div>
    <div id="drrmIndicatorChart" class="chart-box"></div>
  </article>

  <article class="card">
    <div class="card-header">
      <div>
        <h3>Indicator Totals Summary</h3>
        <p class="card-sub">Consolidated across affected Legazpi barangays</p>
      </div>
    </div>
    <div class="table-wrap">
      <table class="data-table compact-table">
        <thead>
          <tr>
            <th>Indicator</th>
            <th class="num">Male</th>
            <th class="num">Female</th>
            <th class="num">NB</th>
            <th class="num">Total</th>
          </tr>
        </thead>
        <tbody id="drrmIndicatorTotalsBody">
          <tr><td colspan="5" class="empty-cell">Select a DRRM event...</td></tr>
        </tbody>
      </table>
    </div>
  </article>
</section>

<!-- Barangay-by-Barangay SADD Matrix -->
<section class="card">
  <div class="card-header">
    <div>
      <h3>Barangay-Disaggregated DRRM Matrix (All 40 Barangays)</h3>
      <p class="card-sub">Click a barangay row to encode or update SADD evacuation and relief counts</p>
    </div>
    <div class="btn-row">
      <input type="search" id="drrmBrgySearch" class="form-control compact" placeholder="Filter barangay...">
      <label class="checkbox-inline">
        <input type="checkbox" id="drrmOnlyAffected"> Show affected only
      </label>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Barangay</th>
          <th>District</th>
          <th class="num">Total Evacuees (M/F/NB)</th>
          <th class="num">Children 0–17</th>
          <th class="num">Seniors 60+</th>
          <th class="num">PWDs</th>
          <th class="num">Food Packs (HH Sex)</th>
          <?php if ($canEdit): ?><th class="actions-col">Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody id="drrmMatrixBody">
        <tr><td colspan="<?= $canEdit ? 8 : 7 ?>" class="empty-cell">Loading barangay DRRM data...</td></tr>
      </tbody>
    </table>
  </div>
</section>

<?php if ($canEdit): ?>
<!-- Create / Edit Disaster Event Modal -->
<div class="modal-backdrop hidden" id="drrmEventModal" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="drrmEventModalTitle">New Disaster Event</h3>
      <button type="button" class="icon-btn" id="closeEventModal">&times;</button>
    </div>
    <form id="drrmEventForm" class="stack-form">
      <input type="hidden" id="evId" value="0">
      <div class="form-group">
        <label for="evName">Disaster / Operation Name *</label>
        <input type="text" id="evName" required placeholder="e.g., Typhoon Kristine Response">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label for="evType">Disaster Type *</label>
          <select id="evType" required>
            <option value="Typhoon / Flood">Typhoon / Flood</option>
            <option value="Volcanic Activity">Volcanic Activity (Mt. Mayon)</option>
            <option value="Earthquake">Earthquake</option>
            <option value="Fire / Urban Incident">Fire / Urban Incident</option>
            <option value="Preparedness Drill">Preparedness Drill</option>
          </select>
        </div>
        <div class="form-group">
          <label for="evDate">Date of Disaster *</label>
          <input type="date" id="evDate" required value="<?= e(date('Y-m-d')) ?>">
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label for="evAlert">Alert / Signal Level</label>
          <input type="text" id="evAlert" placeholder="e.g., Signal No. 3 / Alert Level 3">
        </div>
        <div class="form-group">
          <label for="evStatus">Status</label>
          <select id="evStatus">
            <option value="Active Monitoring">Active Monitoring</option>
            <option value="Response">Response</option>
            <option value="Recovery">Recovery</option>
            <option value="Closed">Closed</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="evRemarks">Remarks / Situation Notes</label>
        <textarea id="evRemarks" rows="2"></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" id="cancelEventModal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Disaster Event</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Barangay SADD Counts Modal -->
<div class="modal-backdrop hidden" id="drrmBrgyModal" role="dialog" aria-modal="true">
  <div class="modal-card modal-lg">
    <div class="modal-header">
      <h3 id="drrmBrgyModalTitle">Update Barangay DRRM SADD Data</h3>
      <button type="button" class="icon-btn" id="closeBrgyModal">&times;</button>
    </div>
    <form id="drrmBrgyForm" class="stack-form">
      <input type="hidden" id="drrmBrgyId">
      <div class="table-wrap">
        <table class="data-table compact-table">
          <thead>
            <tr>
              <th>Indicator</th>
              <th>Male / Male HH</th>
              <th>Female / Female HH</th>
              <th>Non-Binary / NB HH</th>
            </tr>
          </thead>
          <tbody id="drrmModalRows"></tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" id="cancelBrgyModal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Barangay Data</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
render_layout_end(['assets/js/drrm.js']);

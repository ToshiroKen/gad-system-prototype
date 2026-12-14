<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login(false);
render_layout_start('Statistical Reports & Multi-Format Export', 'reports', $user);
?>

<section class="card no-print">
  <div class="card-header">
    <div>
      <h3>Report Builder &amp; Export Center</h3>
      <p class="card-sub">Generate, preview, print, and download GAD statistical reports in Excel (.xlsx), CSV, or Print/PDF format</p>
    </div>
  </div>

  <form id="reportFilterForm" class="filter-bar">
    <div class="form-group">
      <label for="repType">Report Module</label>
      <select id="repType">
        <option value="executive_summary">Executive Consolidated Summary (All Modules)</option>
        <option value="repository">Central GAD Repository (Categories 01A–09)</option>
        <option value="drrm">DRRM Module (Category 10 — SADD &amp; Relief)</option>
        <option value="internal_office">Internal Office Personnel Complement (01.1)</option>
      </select>
    </div>
    <div class="form-group" id="repCategoryWrap">
      <label for="repCategory">Category Filter</label>
      <select id="repCategory">
        <option value="">All Categories</option>
      </select>
    </div>
    <div class="form-group hidden" id="repEventWrap">
      <label for="repEvent">DRRM Event</label>
      <select id="repEvent">
        <option value="0">All Recorded Events</option>
      </select>
    </div>
    <div class="form-group">
      <label for="repYear">Calendar Year</label>
      <select id="repYear">
        <option value="2026">2026</option>
        <option value="2025">2025</option>
      </select>
    </div>
    <div class="form-group filter-actions">
      <button type="submit" class="btn btn-primary btn-sm">Preview Report</button>
    </div>
  </form>

  <div class="btn-row">
    <button type="button" id="exportXlsxBtn" class="btn btn-primary btn-sm">Download Excel (.xlsx)</button>
    <button type="button" id="exportCsvBtn" class="btn btn-outline btn-sm">Download CSV (.csv)</button>
    <button type="button" id="printReportBtn" class="btn btn-outline btn-sm">Print / Save as PDF</button>
  </div>
</section>

<!-- Printable Official LGU Report Sheet -->
<section class="card printable-report" id="reportPreviewCard">
  <div class="print-letterhead">
    <img src="<?= e(APP_LOGO_PATH) ?>" alt="Legazpi City Seal" class="letterhead-seal">
    <div class="letterhead-kicker">REPUBLIC OF THE PHILIPPINES &bull; PROVINCE OF ALBAY</div>
    <h2>CITY GOVERNMENT OF LEGAZPI</h2>
    <div class="letterhead-office">Gender and Development (GAD) Section &bull; 1st Floor, City Hall Compound, Legazpi City</div>
    <hr class="letterhead-rule">
    <h3 id="repTitle">Loading Report...</h3>
    <p id="repSubtitle" class="muted-text"></p>
    <div id="repMeta" class="rep-meta-line"></div>
  </div>

  <div class="table-wrap">
    <table class="data-table compact-table" id="repTable">
      <thead id="repThead"></thead>
      <tbody id="repTbody">
        <tr><td class="empty-cell">Generating preview...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="print-signoff">
    <div>
      <div class="sig-line">Prepared by: <?= e($user['full_name']) ?></div>
      <div class="sig-role"><?= e($user['office_position']) ?></div>
    </div>
    <div>
      <div class="sig-line">Noted by: <?= e(report_noted_by()) ?></div>
      <div class="sig-role">Officer-in-Charge, Gender and Development Office</div>
    </div>
  </div>
</section>

<?php
render_layout_end(['assets/js/reports.js']);

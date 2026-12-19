<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_login(false);
$canEdit = in_array($user['role'], ['admin', 'staff'], true);
render_layout_start('Central GAD Data Repository', 'repository', $user);
?>

<section class="card">
  <div class="card-header">
    <div>
      <h3>Fast Search &amp; Record Explorer (Categories 01A–09)</h3>
      <p class="card-sub">Filter sex-disaggregated records across all 40 Legazpi City barangays</p>
    </div>
    <div class="btn-row">
      <?php if ($canEdit): ?>
        <button type="button" id="addRecordBtn" class="btn btn-primary btn-sm">+ Add / Update Record</button>
      <?php endif; ?>
      <a href="reports.php?type=repository" class="btn btn-outline btn-sm">Export View</a>
    </div>
  </div>

  <form id="repoFilterForm" class="filter-bar">
    <div class="form-group">
      <label for="filterSearch">Keyword Search</label>
      <input type="search" id="filterSearch" placeholder="Barangay, indicator, group...">
    </div>
    <div class="filter-rail">
    <div class="form-group">
      <label for="filterCategory">Category</label>
      <select id="filterCategory">
        <option value="">All Categories (01A–09)</option>
      </select>
    </div>
    <div class="form-group">
      <label for="filterSubcategory">Sub-Category</label>
      <select id="filterSubcategory">
        <option value="">All Sub-Categories</option>
      </select>
    </div>
    <div class="form-group">
      <label for="filterBarangay">Barangay</label>
      <select id="filterBarangay">
        <option value="">All 40 Barangays</option>
      </select>
    </div>
    <div class="form-group">
      <label for="filterYear">Year</label>
      <select id="filterYear">
        <option value="2026">2026</option>
        <option value="2025">2025</option>
        <option value="">All Years</option>
      </select>
    </div>
    <div class="form-group filter-actions">
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <button type="button" id="resetFilterBtn" class="btn btn-outline btn-sm">Reset</button>
    </div>
    </div>
  </form>

  <!-- Filtered Totals Banner -->
  <div class="summary-strip" id="repoSummaryStrip">
    <div><span>Matched Records</span><strong id="sumRecords">0</strong></div>
    <div><span>Male</span><strong id="sumMale">0</strong></div>
    <div><span>Female</span><strong id="sumFemale">0</strong></div>
    <div><span>Non-Binary</span><strong id="sumNB">0</strong></div>
    <div><span>Grand Total</span><strong id="sumTotal">0</strong></div>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Year / Period</th>
          <th>Barangay</th>
          <th>Category</th>
          <th>Sub-Category</th>
          <th class="num">Male</th>
          <th class="num">Female</th>
          <th class="num">Non-Binary</th>
          <th class="num">Total</th>
          <?php if ($canEdit): ?>
            <th class="actions-col">Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody id="repoTableBody">
        <tr><td colspan="<?= $canEdit ? 9 : 8 ?>" class="empty-cell">Loading repository records...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="pagination-bar" id="repoPagination"></div>
</section>

<?php if ($canEdit): ?>
<!-- Add / Edit Record Modal -->
<div class="modal-backdrop hidden" id="recordModal" role="dialog" aria-modal="true" aria-labelledby="recordModalTitle">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="recordModalTitle">Add / Update GAD Record</h3>
      <button type="button" class="icon-btn" id="closeRecordModal" aria-label="Close">&times;</button>
    </div>
    <form id="recordForm" class="stack-form">
      <div class="grid-2">
        <div class="form-group">
          <label for="recCategory">Category *</label>
          <select id="recCategory" required></select>
        </div>
        <div class="form-group">
          <label for="recSubcategory">Sub-Category *</label>
          <select id="recSubcategory" required></select>
        </div>
      </div>
      <div class="grid-3">
        <div class="form-group">
          <label for="recBarangay">Barangay *</label>
          <select id="recBarangay" required></select>
        </div>
        <div class="form-group">
          <label for="recYear">Calendar Year *</label>
          <input type="number" id="recYear" value="2026" min="2000" max="2100" required>
        </div>
        <div class="form-group">
          <label for="recPeriod">Period</label>
          <select id="recPeriod">
            <option value="Annual">Annual</option>
            <option value="Q1">Q1</option>
            <option value="Q2">Q2</option>
            <option value="Q3">Q3</option>
            <option value="Q4">Q4</option>
          </select>
        </div>
      </div>
      <div class="grid-3">
        <div class="form-group">
          <label for="recMale">Male Count</label>
          <input type="number" id="recMale" min="0" value="0" required>
        </div>
        <div class="form-group">
          <label for="recFemale">Female Count</label>
          <input type="number" id="recFemale" min="0" value="0" required>
        </div>
        <div class="form-group">
          <label for="recNB">Non-Binary Count</label>
          <input type="number" id="recNB" min="0" value="0" required>
        </div>
      </div>
      <div class="form-group">
        <label for="recRemarks">Remarks / Source Note</label>
        <input type="text" id="recRemarks" maxlength="255" placeholder="Optional source office reference">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" id="cancelRecordModal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Record</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
render_layout_end(['assets/js/repository.js']);

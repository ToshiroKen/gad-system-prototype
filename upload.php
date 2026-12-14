<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin', 'staff'], false);
render_layout_start('Standardized Excel Upload & Validation', 'upload', $user);
?>

<section class="grid-2">
  <article class="card">
    <div class="card-header">
      <div>
        <h3>1. Upload &amp; Validate Spreadsheet (.xlsx / .csv)</h3>
        <p class="card-sub">Validates barangays, departments, headers, and counts before saving to the repository</p>
      </div>
    </div>

    <form id="uploadForm" class="stack-form">
      <div class="form-group">
        <label for="uploadTemplate">Target Standardized Template *</label>
        <select id="uploadTemplate" name="template_code" required></select>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="uploadYear">Calendar Year *</label>
          <input type="number" id="uploadYear" name="calendar_year" value="2026" min="2000" max="2100" required>
        </div>
        <div class="form-group">
          <label for="uploadPeriod">Reporting Period</label>
          <select id="uploadPeriod" name="reporting_period">
            <option value="Annual">Annual</option>
            <option value="Q1">Q1</option>
            <option value="Q2">Q2</option>
            <option value="Q3">Q3</option>
            <option value="Q4">Q4</option>
            <option value="Event">Disaster Event</option>
          </select>
        </div>
      </div>

      <!-- Optional DRRM fields shown when template 10 is selected -->
      <div id="drrmMetaFields" class="drrm-upload-box hidden">
        <div class="box-title">DRRM Event Metadata (Optional — overrides Sheet Row 3)</div>
        <div class="grid-3">
          <div class="form-group">
            <label for="disasterName">Disaster Name</label>
            <input type="text" id="disasterName" name="disaster_name" placeholder="e.g. Typhoon Kristine">
          </div>
          <div class="form-group">
            <label for="disasterDate">Date</label>
            <input type="date" id="disasterDate" name="disaster_date" value="<?= e(date('Y-m-d')) ?>">
          </div>
          <div class="form-group">
            <label for="disasterType">Type</label>
            <input type="text" id="disasterType" name="disaster_type" placeholder="Typhoon / Volcanic / Flood">
          </div>
        </div>
      </div>

      <div class="dropzone" id="uploadDropzone">
        <input type="file" id="uploadFile" name="file" accept=".xlsx,.csv" required>
        <div class="dropzone-label">
          <strong>Choose an Excel (.xlsx) or CSV file</strong> or drag &amp; drop here
          <span id="selectedFileName" class="muted-text">Max 10 MB &bull; Matches output_folder/initial_templates/*.xlsx</span>
        </div>
      </div>

      <div class="btn-row">
        <button type="button" id="validateBtn" class="btn btn-outline">Step 1: Validate File Only</button>
        <button type="button" id="commitBtn" class="btn btn-primary" disabled>Step 2: Commit Validated Data to the Repository</button>
      </div>
    </form>
  </article>

  <article class="card">
    <div class="card-header">
      <div>
        <h3>2. Download Blank Standardized Templates</h3>
        <p class="card-sub">Pre-formatted with Legazpi's 40 barangays or 25 departments</p>
      </div>
    </div>
    <div id="templateDownloadGrid" class="template-list">
      <div class="muted-text">Loading standardized templates...</div>
    </div>
  </article>
</section>

<!-- Validation Results Panel -->
<section class="card hidden" id="validationResultCard">
  <div class="card-header">
    <div>
      <h3>Validation &amp; Preview Report</h3>
      <p class="card-sub" id="validationSummaryText"></p>
    </div>
    <span id="validationBadge" class="status-badge"></span>
  </div>

  <div id="validationErrorsWrap" class="hidden">
    <h4 class="section-mini-title text-danger">Validation Errors Found (Upload Rejected Until Fixed)</h4>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Row</th><th>Column</th><th>Validation Message</th></tr>
        </thead>
        <tbody id="validationErrorsBody"></tbody>
      </table>
    </div>
  </div>

  <div id="validationPreviewWrap" class="hidden">
    <h4 class="section-mini-title">Parsed Data Preview (First 8 Rows)</h4>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Barangay / Department</th><th class="num">Male</th><th class="num">Female</th><th class="num">Non-Binary</th><th class="num">Total</th></tr>
        </thead>
        <tbody id="validationPreviewBody"></tbody>
      </table>
    </div>
  </div>
</section>

<!-- Upload History -->
<section class="card">
  <div class="card-header">
    <div>
      <h3>Upload Batch History</h3>
      <p class="card-sub">Log of validated, imported, and rejected spreadsheet uploads</p>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>File Name</th>
          <th>Module</th>
          <th>Template</th>
          <th>Year / Period</th>
          <th class="num">Rows Read</th>
          <th class="num">Entries</th>
          <th class="num">Errors</th>
          <th>Status</th>
          <th>Uploaded By</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody id="uploadHistoryBody">
        <tr><td colspan="11" class="empty-cell">Loading upload history...</td></tr>
      </tbody>
    </table>
  </div>
</section>

<?php
render_layout_end(['assets/js/upload.js']);

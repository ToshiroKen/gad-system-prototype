<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = current_user();
if (!$user) {
    $csrf = csrf_token();
    $isDemo = db_driver() === 'json';
    $ogUrl = 'https://gad-system-prototype-demo.vercel.app/';
    $ogDescription = 'Sex-disaggregated records for 40 barangays, DRRM events and 25 city offices. Every module runs on fictional sample data.';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <meta name="theme-color" content="#e9e9e7">
  <title>Sign In — <?= e(APP_NAME) ?></title>
  <?php if ($isDemo): ?>
  <meta name="description" content="<?= e($ogDescription) ?>">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Legazpi GAD Data Repository">
  <meta property="og:title" content="Legazpi GAD Data Repository — demo">
  <meta property="og:description" content="<?= e($ogDescription) ?>">
  <meta property="og:url" content="<?= e($ogUrl) ?>">
  <meta property="og:image" content="<?= e($ogUrl) ?>assets/img/og-demo.jpg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="The City of Legazpi GAD seal on a soft grey ground">
  <meta name="twitter:card" content="summary_large_image">
  <?php endif; ?>
  <link rel="preload" href="assets/fonts/Outfit-Variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="login-body">
  <div class="login-shell">
    <section class="login-hero">
      <div class="hero-badge">
        <img src="<?= e(APP_LOGO_PATH) ?>" alt="" class="brand-seal">
        <span>City of Legazpi · GAD Data Repository</span>
      </div>
      <h1>Gender and Development data, in one place.</h1>
      <p class="hero-lead">
        Sex-disaggregated records for 40 barangays, DRRM events and 25 city offices.
      </p>
      <?php if ($isDemo): ?>
        <span class="hero-chip">Demo · sample data</span>
      <?php endif; ?>
      <div class="hero-highlights">
        <div class="hero-item">
          <strong>40 Barangays</strong>
          <span>Standardized Categories 01–09</span>
        </div>
        <div class="hero-item">
          <strong>DRRM Module</strong>
          <span>Separate SADD Evacuation &amp; Relief</span>
        </div>
        <div class="hero-item">
          <strong>Internal Office</strong>
          <span>25 City Hall Departments</span>
        </div>
      </div>
      <p class="hero-office">
        Gender and Development (GAD) Section &bull; 1st Floor, City Hall Compound, Rizal St., Old Albay District, Legazpi City
      </p>
    </section>

    <section class="login-card">
      <div class="login-card-header">
        <img src="<?= e(APP_LOGO_PATH) ?>" alt="Legazpi City GAD Seal" class="brand-seal lg">
        <h2>Sign in</h2>
        <p>Use your GAD Office account</p>
      </div>

      <form id="loginForm" class="stack-form" novalidate>
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required autocomplete="username" placeholder="Enter username">
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter password">
        </div>
        <div id="loginError" class="alert alert-danger hidden" role="alert"></div>
        <button type="submit" id="loginSubmit" class="btn btn-primary btn-block">Sign In to Repository</button>
      </form>

      <details class="demo-credentials"<?= $isDemo ? ' open' : '' ?>>
        <summary class="demo-title">Demo accounts (click to fill)</summary>
        <div class="demo-grid">
          <button type="button" class="demo-btn" data-user="admin" data-pass="LegazpiGAD@2026">
            <strong>Admin (OIC)</strong>
            <span>admin / LegazpiGAD@2026</span>
          </button>
          <button type="button" class="demo-btn" data-user="staff" data-pass="StaffGAD@2026">
            <strong>GAD Staff</strong>
            <span>staff / StaffGAD@2026</span>
          </button>
          <button type="button" class="demo-btn" data-user="viewer" data-pass="ViewerGAD@2026">
            <strong>Viewer</strong>
            <span>viewer / ViewerGAD@2026</span>
          </button>
        </div>
      </details>
    </section>
  </div>
  <script src="assets/js/app.js"></script>
  <script>
    document.querySelectorAll('.demo-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById('username').value = btn.dataset.user;
        document.getElementById('password').value = btn.dataset.pass;
      });
    });

    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('loginError');
      const submitBtn = document.getElementById('loginSubmit');
      errBox.classList.add('hidden');
      submitBtn.disabled = true;
      submitBtn.textContent = 'Signing in...';

      try {
        const res = await apiFetch('api/auth.php', {
          method: 'POST',
          body: JSON.stringify({
            action: 'login',
            username: document.getElementById('username').value.trim(),
            password: document.getElementById('password').value
          })
        });
        if (res.ok) {
          window.location.href = 'index.php';
        }
      } catch (err) {
        errBox.textContent = err.message || 'Sign in failed.';
        errBox.classList.remove('hidden');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Sign In to Repository';
      }
    });
  </script>
</body>
</html>
    <?php
    exit;
}

render_layout_start('Executive GAD Dashboard', 'dashboard', $user);
?>

<section class="toolbar-card no-print">
  <div class="toolbar-left">
    <span class="pill-info">Consolidated Sex-Disaggregated Overview</span>
    <span class="muted-text">Includes Barangay Repository (01–09), DRRM Module (10), &amp; Internal Office (01.1)</span>
  </div>
  <div class="toolbar-right">
    <label class="inline-label" for="dashYearSelect">Calendar Year:</label>
    <select id="dashYearSelect" class="form-control compact">
      <option value="2026">2026</option>
    </select>
    <a href="reports.php" class="btn btn-outline btn-sm">Generate Reports</a>
    <?php if ($user['role'] !== 'viewer'): ?>
      <a href="upload.php" class="btn btn-primary btn-sm">+ Upload Excel Data</a>
    <?php endif; ?>
  </div>
</section>

<!-- KPI Row -->
<section class="kpi-grid" id="dashKpis">
  <article class="kpi-card accent-navy">
    <div class="kpi-label">Repository Total Count</div>
    <div class="kpi-value" id="kpiGrandTotal">—</div>
    <div class="kpi-sub" id="kpiRecordMeta">Loading records...</div>
  </article>
  <article class="kpi-card accent-blue">
    <div class="kpi-label">Male</div>
    <div class="kpi-value" id="kpiMale">—</div>
    <div class="kpi-sub" id="kpiMalePct">0.0% share</div>
  </article>
  <article class="kpi-card accent-rose">
    <div class="kpi-label">Female</div>
    <div class="kpi-value" id="kpiFemale">—</div>
    <div class="kpi-sub" id="kpiFemalePct">0.0% share</div>
  </article>
  <article class="kpi-card accent-teal">
    <div class="kpi-label">Non-Binary</div>
    <div class="kpi-value" id="kpiNB">—</div>
    <div class="kpi-sub" id="kpiNBPct">0.0% share</div>
  </article>
</section>

<!-- Main Charts Grid -->
<section class="grid-2">
  <article class="card">
    <div class="card-header">
      <div>
        <h3>Sex Disaggregation by GAD Category (01A–09)</h3>
        <p class="card-sub">Male, Female, and Non-Binary distribution per sector</p>
      </div>
    </div>
    <div id="categoryBarChart" class="chart-box"></div>
  </article>

  <article class="card">
    <div class="card-header">
      <div>
        <h3>Overall Repository Gender Share</h3>
        <p class="card-sub">Proportional distribution across all uploaded datasets</p>
      </div>
    </div>
    <div id="sexDonutChart" class="chart-box center-box"></div>
  </article>
</section>

<!-- Top Barangays + Separate Module Highlights -->
<section class="grid-2">
  <div class="stack-cards">
    <article class="card">
      <div class="card-header">
        <div>
          <h3>Top 10 Barangays by Population Profile</h3>
          <p class="card-sub">Category 06 — Total Population disaggregated by sex</p>
        </div>
        <a href="repository.php?category=06" class="link-btn">View All &rarr;</a>
      </div>
      <div id="topBarangaysChart" class="chart-box" data-summary-target="topBarangaysSummary"></div>
    </article>

    <article class="card">
      <div class="card-header">
        <div>
          <h3>Top 10 Sex Split</h3>
        </div>
      </div>
      <div id="topBarangaysSummary" class="sex-summary"></div>
    </article>
  </div>

  <div class="stack-cards">
    <article class="card highlight-drrm">
      <div class="card-header">
        <div>
          <h3>DRRM Separate Module (Category 10)</h3>
          <p class="card-sub">Disaster Evacuation (SADD) &amp; Relief Recipients</p>
        </div>
        <a href="drrm.php" class="btn btn-sm btn-outline">Open DRRM &rarr;</a>
      </div>
      <div class="mini-stats" id="dashDrrmStats">
        <div><span>Events Recorded</span><strong id="drrmEventsCount">—</strong></div>
        <div><span>Total Evacuees</span><strong id="drrmEvacTotal">—</strong></div>
        <div><span>Relief Recipients</span><strong id="drrmReliefTotal">—</strong></div>
      </div>
      <div class="mini-list" id="dashDrrmEvents"></div>
    </article>

    <article class="card highlight-internal">
      <div class="card-header">
        <div>
          <h3>Internal Office Module (01.1)</h3>
          <p class="card-sub">City Government Personnel Complement (25 Offices)</p>
        </div>
        <a href="internal_office.php" class="btn btn-sm btn-outline">Open Module &rarr;</a>
      </div>
      <div class="mini-stats">
        <div><span>Departments</span><strong id="ioDeptCount">—</strong></div>
        <div><span>Total Workforce</span><strong id="ioGrandTotal">—</strong></div>
        <div><span>M / F / NB</span><strong id="ioSexSplit">—</strong></div>
      </div>
    </article>
  </div>
</section>

<!-- Recent Upload Batches -->
<section class="card">
  <div class="card-header">
    <div>
      <h3>Recent Validated Excel / CSV Uploads</h3>
      <p class="card-sub">Central audit trail of standardized spreadsheet imports</p>
    </div>
    <?php if ($user['role'] !== 'viewer'): ?>
      <a href="upload.php" class="link-btn">Go to Upload Center &rarr;</a>
    <?php endif; ?>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>File Name</th>
          <th>Module</th>
          <th>Template</th>
          <th>Year</th>
          <th>Imported Entries</th>
          <th>Status</th>
          <th>Uploaded By</th>
          <th>Timestamp</th>
        </tr>
      </thead>
      <tbody id="recentUploadsBody">
        <tr><td colspan="8" class="empty-cell">Loading recent uploads...</td></tr>
      </tbody>
    </table>
  </div>
</section>

<?php
render_layout_end(['assets/js/dashboard.js']);

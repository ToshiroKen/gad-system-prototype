<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Shared Layout Shell for Authenticated Pages
 */
function render_layout_start(string $title, string $activeNav, array $user): void
{
    $csrf = csrf_token();
    $roleLabel = match ($user['role']) {
        'admin' => 'Administrator (OIC)',
        'staff' => 'GAD Staff',
        default => 'Viewer / Researcher',
    };
    $navItems = [
        ['id' => 'dashboard',       'href' => 'index.php',           'label' => 'Dashboard',         'badge' => '',     'roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'repository',      'href' => 'repository.php',      'label' => 'GAD Repository',    'badge' => '01–09','roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'upload',          'href' => 'upload.php',          'label' => 'Excel Upload',      'badge' => 'XLSX', 'roles' => ['admin', 'staff']],
        ['id' => 'drrm',            'href' => 'drrm.php',            'label' => 'DRRM Module',       'badge' => '10',   'roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'internal_office', 'href' => 'internal_office.php', 'label' => 'Internal Office',   'badge' => '01.1', 'roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'reports',         'href' => 'reports.php',         'label' => 'Reports & Export',  'badge' => '',     'roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'admin',           'href' => 'admin.php',           'label' => 'Admin & Backups',   'badge' => '',     'roles' => ['admin']],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <meta name="user-role" content="<?= e($user['role']) ?>">
  <title><?= e($title) ?> — <?= e(APP_SHORT_NAME) ?></title>
  <link rel="stylesheet" href="assets/css/styles.css">
  <link rel="stylesheet" href="assets/css/print.css" media="print">
</head>
<body class="app-body">
  <div class="app-shell">
    <aside class="sidebar no-print" id="appSidebar">
      <div class="sidebar-brand">
        <img src="<?= e(APP_LOGO_PATH) ?>" alt="Legazpi GAD Seal" class="brand-seal">
        <div class="brand-text">
          <div class="brand-title">City of Legazpi</div>
          <div class="brand-sub">GAD Data Repository</div>
        </div>
      </div>

      <div class="sidebar-section-label">Navigation</div>
      <nav class="sidebar-nav" aria-label="Main navigation">
        <?php foreach ($navItems as $item): ?>
          <?php if (!in_array($user['role'], $item['roles'], true)) continue; ?>
          <a href="<?= e($item['href']) ?>"
             class="nav-link <?= $activeNav === $item['id'] ? 'active' : '' ?>">
            <span class="nav-dot"></span>
            <span class="nav-label"><?= e($item['label']) ?></span>
            <?php if ($item['badge'] !== ''): ?>
              <span class="nav-badge"><?= e($item['badge']) ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="sidebar-footer">
        <div class="user-card">
          <div class="user-avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
          <div class="user-meta">
            <div class="user-name"><?= e($user['full_name']) ?></div>
            <div class="user-role-pill role-<?= e($user['role']) ?>"><?= e($roleLabel) ?></div>
          </div>
        </div>
        <button type="button" id="logoutBtn" class="btn btn-outline-light btn-sm btn-block">Sign Out</button>
      </div>
    </aside>

    <div class="main-area">
      <header class="topbar no-print">
        <div class="topbar-left">
          <button type="button" id="sidebarToggle" class="icon-btn mobile-only" aria-label="Toggle menu">&#9776;</button>
          <div>
            <h1 class="page-heading"><?= e($title) ?></h1>
            <p class="page-subtitle"><?= e(APP_CLIENT) ?></p>
          </div>
        </div>
        <div class="topbar-right">
          <span class="status-chip">
            <span class="status-dot"></span>
            MySQL Repository Active
          </span>
          <span class="date-chip"><?= e(date('M d, Y')) ?></span>
        </div>
      </header>

      <main class="page-content">
        <div id="toastContainer" class="toast-container no-print" aria-live="polite"></div>
    <?php
}

function render_layout_end(array $pageScripts = []): void
{
    ?>
      </main>
      <footer class="app-footer no-print">
        <span><?= e(APP_NAME) ?> &bull; v<?= e(APP_VERSION) ?></span>
        <span>RA 10173 Data Privacy Compliant Prototype &bull; City Hall Compound, Legazpi City</span>
      </footer>
    </div>
  </div>
  <script src="assets/js/app.js"></script>
  <?php foreach ($pageScripts as $src): ?>
    <script src="<?= e($src) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
    <?php
}

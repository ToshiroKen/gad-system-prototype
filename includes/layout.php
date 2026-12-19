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
        ['id' => 'upload',          'href' => 'upload.php',          'label' => 'Excel Upload',      'badge' => '','roles' => ['admin', 'staff']],
        ['id' => 'drrm',            'href' => 'drrm.php',            'label' => 'DRRM Module',       'badge' => '10',   'roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'internal_office', 'href' => 'internal_office.php', 'label' => 'Internal Office',   'badge' => '01.1', 'roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'reports',         'href' => 'reports.php',         'label' => 'Reports & Export',  'badge' => '',     'roles' => ['admin', 'staff', 'viewer']],
        ['id' => 'admin',           'href' => 'admin.php',           'label' => 'Admin & Backups',   'badge' => '',     'roles' => ['admin']],
    ];
    // Static inline icons (24px grid, 1.6 stroke), one family.
    $navIcons = [
        'dashboard'       => '<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>',
        'repository'      => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'upload'          => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
        'drrm'            => '<path d="m3 20 6-11 4 7 3-4 5 8Z"/>',
        'internal_office' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M9 11h6M9 15h3"/>',
        'reports'         => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"/><path d="M14 3v6h6M8 14h8M8 17h5"/>',
        'admin'           => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>',
    ];

    // Phone shell: four labelled tabs, the rest of the role's pages behind More.
    $tabLabels = ['dashboard' => 'Home', 'repository' => 'Records', 'drrm' => 'DRRM', 'reports' => 'Reports'];
    $phoneTitles = ['dashboard' => 'Dashboard', 'repository' => 'GAD Repository', 'upload' => 'Excel Upload', 'drrm' => 'DRRM',
        'internal_office' => 'Internal Office', 'reports' => 'Reports', 'admin' => 'Admin'];
    $allowed = array_values(array_filter($navItems, static fn (array $i): bool => in_array($user['role'], $i['roles'], true)));
    $tabItems = [];
    $moreItems = [];
    foreach ($allowed as $item) {
        if (isset($tabLabels[$item['id']])) {
            $tabItems[] = $item + ['tab' => $tabLabels[$item['id']]];
        } else {
            $moreItems[] = $item;
        }
    }
    $moreActive = in_array($activeNav, array_column($moreItems, 'id'), true);
    $phoneTitle = $phoneTitles[$activeNav] ?? $title;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <meta name="user-role" content="<?= e($user['role']) ?>">
  <?php if (demo_locked()): ?>
  <meta name="demo-lock" content="1" data-label="<?= e(DEMO_LOCK_LABEL) ?>">
  <?php endif; ?>
  <meta name="theme-color" content="#e9e9e7">
  <title><?= e($title) ?> — <?= e(APP_SHORT_NAME) ?></title>
  <link rel="preload" href="assets/fonts/Outfit-Variable.woff2" as="font" type="font/woff2" crossorigin>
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

      <nav class="sidebar-nav" aria-label="Main navigation">
        <?php foreach ($navItems as $item): ?>
          <?php if (!in_array($user['role'], $item['roles'], true)) continue; ?>
          <a href="<?= e($item['href']) ?>"
             data-nav="<?= e($item['id']) ?>"
             class="nav-link <?= $activeNav === $item['id'] ? 'active' : '' ?>"<?= $activeNav === $item['id'] ? ' aria-current="page"' : '' ?>>
            <span class="nav-dot" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><?= $navIcons[$item['id']] ?></svg></span>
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
        <button type="button" id="logoutBtn" data-logout class="btn btn-outline-light btn-sm btn-block">Sign Out</button>
      </div>
    </aside>

    <div class="main-area">
      <header class="topbar no-print<?= $activeNav === 'dashboard' ? ' is-home' : '' ?>">
        <div class="topbar-left">
          <?php if ($activeNav === 'dashboard'): ?>
            <div class="phone-greeting mobile-only">
              <span class="user-avatar" aria-hidden="true"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
              <span><small>Welcome back</small><strong><?= e($user['full_name']) ?></strong></span>
            </div>
          <?php else: ?>
            <a href="index.php" class="icon-btn phone-back mobile-only" aria-label="Back to the dashboard"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></a>
            <span class="phone-title mobile-only" aria-hidden="true"><?= e($phoneTitle) ?></span>
          <?php endif; ?>
          <div class="topbar-titles">
            <h1 class="page-heading"><?= e($title) ?></h1>
            <p class="page-subtitle"><?= e(APP_CLIENT) ?></p>
          </div>
        </div>
      </header>

      <nav class="tabbar no-print" aria-label="Main navigation (phone)">
        <?php foreach ($tabItems as $item): ?>
          <a href="<?= e($item['href']) ?>" class="tab<?= $activeNav === $item['id'] ? ' active' : '' ?>"<?= $activeNav === $item['id'] ? ' aria-current="page"' : '' ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $navIcons[$item['id']] ?></svg>
            <span><?= e($item['tab']) ?></span>
          </a>
        <?php endforeach; ?>
        <button type="button" class="tab<?= $moreActive ? ' active' : '' ?>" id="moreTab" aria-haspopup="dialog" aria-controls="moreSheet" aria-expanded="false">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
          <span>More</span>
        </button>
      </nav>
      <div class="modal-backdrop more-backdrop hidden no-print" id="moreSheet" role="dialog" aria-modal="true" aria-label="More pages and account">
        <div class="modal-card more-card">
          <nav class="more-list" aria-label="More pages">
            <?php foreach ($moreItems as $item): ?>
              <a href="<?= e($item['href']) ?>" class="more-link<?= $activeNav === $item['id'] ? ' active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $navIcons[$item['id']] ?></svg>
                <span><?= e($item['label']) ?></span>
              </a>
            <?php endforeach; ?>
          </nav>
          <div class="user-card more-user">
            <div class="user-avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
            <div class="user-meta">
              <div class="user-name"><?= e($user['full_name']) ?></div>
              <div class="user-role-pill"><?= e($roleLabel) ?></div>
            </div>
          </div>
          <button type="button" data-logout class="btn btn-outline btn-block">Sign Out</button>
        </div>
      </div>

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
        <?php if (db_driver() === 'json'): ?>
          <span class="footer-note">Sample data for demonstration. Changes may reset.</span>
        <?php endif; ?>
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

/** Full app page for a signed-in user who opened a page their role cannot use (HTTP 403 is set by the caller). */
function render_forbidden_page(array $user): void
{
    $roleLabel = match ($user['role']) {
        'admin' => 'Administrator',
        'staff' => 'GAD Staff',
        default => 'Viewer',
    };
    render_layout_start('Access denied', '', $user);
    ?>
        <section class="card forbidden-card" data-testid="forbidden">
          <h2>You don't have access to this page</h2>
          <p class="card-sub">Your account is signed in as <strong><?= e($roleLabel) ?></strong>, and this page is only open to roles with more permissions. Ask the GAD Administrator if you need access.</p>
          <a class="btn btn-primary" href="index.php">Back to the dashboard</a>
        </section>
    <?php
    render_layout_end();
}

<?php
declare(strict_types=1);

/**
 * Front controller: serves every page and API through one function (Vercel) or one
 * router script (`php -S 0.0.0.0:8080 api/vercel.php`).
 * The URL path is looked up in a fixed map; no file path is built from the request.
 */

const ROUTER_ROOT = __DIR__ . '/..';

const ROUTER_PAGES = [
    'index.php', 'repository.php', 'upload.php', 'drrm.php',
    'internal_office.php', 'reports.php', 'admin.php',
];
const ROUTER_APIS = [
    'auth.php', 'records.php', 'upload.php', 'drrm.php', 'internal_office.php',
    'reports.php', 'dashboard.php', 'users.php', 'backup.php',
];

function router_plain(int $status, string $body): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $body;
    exit;
}

/** @return array<string, string> URL path => script path relative to the project root */
function router_map(): array
{
    $map = ['/' => 'index.php'];
    foreach (ROUTER_PAGES as $page) {
        $map['/' . $page] = $page;
    }
    foreach (ROUTER_APIS as $api) {
        $map['/api/' . $api] = 'api/' . $api;
    }
    return $map;
}

/** True when `php -S` can serve this exact /assets/ file itself (never on Vercel, which serves assets statically). */
function router_is_static_asset(string $path): bool
{
    if (!str_starts_with($path, '/assets/') || (string)getenv('VERCEL') !== '') {
        return false;
    }
    $assets = realpath(ROUTER_ROOT . '/assets');
    $file = realpath(ROUTER_ROOT . '/' . ltrim(rawurldecode($path), '/'));
    return $assets !== false && $file !== false && is_file($file) && str_starts_with($file, $assets . DIRECTORY_SEPARATOR);
}

$requestPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if (!is_string($requestPath)) {
    router_plain(404, "Not found\n");
}

if ($requestPath === '/healthz') {
    router_plain(200, "ok\n");
}

if (router_is_static_asset($requestPath)) {
    return false;
}

$target = router_map()[$requestPath] ?? null;
if ($target === null) {
    router_plain(404, "Not found\n");
}

$script = realpath(ROUTER_ROOT . '/' . $target);
if ($script === false) {
    router_plain(404, "Not found\n");
}

ob_start();
chdir(dirname($script));
$_SERVER['SCRIPT_NAME'] = '/' . $target;
$_SERVER['PHP_SELF'] = '/' . $target;
$_SERVER['SCRIPT_FILENAME'] = $script;
require $script;

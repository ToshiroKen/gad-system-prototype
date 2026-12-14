<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Checks the JSON -> SQLite data driver.
 *
 * Usage: php tests/check_json_db.php [--data <dir>] [--app-root <dir>]
 * Prints "OK ..." and exits 0, or "FAIL <check>" and exits 1.
 */

const EXPECTED_COUNTS = [
    'users' => 3,
    'barangays' => 40,
    'departments' => 25,
    'gad_categories' => 10,
    'gad_subcategories' => 82,
];

/** Work directory to delete before exiting; exit() skips finally blocks. */
$GLOBALS['check_work_dir'] = null;

function fail(string $check): never
{
    fwrite(STDOUT, "FAIL {$check}\n");
    if (is_string($GLOBALS['check_work_dir'])) {
        remove_tree($GLOBALS['check_work_dir']);
    }
    exit(1);
}

function option(array $argv, string $name, string $default): string
{
    $index = array_search($name, $argv, true);
    if ($index === false) {
        return $default;
    }
    $value = $argv[$index + 1] ?? null;
    if ($value === null || $value === '') {
        fail("missing value for {$name}");
    }
    return $value;
}

function remove_tree(string $path): void
{
    if (is_dir($path)) {
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                remove_tree($path . '/' . $entry);
            }
        }
        rmdir($path);
        return;
    }
    if (file_exists($path)) {
        unlink($path);
    }
}

function run_child(string $appRoot, string $dataDir, string $dbPath): array
{
    $env = array_merge(getenv(), [
        'GAD_JSON_DATA_DIR' => $dataDir,
        'GAD_JSON_DB_PATH' => $dbPath,
        'GAD_DATA_DRIVER' => 'json',
    ]);
    $process = proc_open(
        [PHP_BINARY, __FILE__, '--child-get-db', '--app-root', $appRoot],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        $env
    );
    if (!is_resource($process)) {
        fail('cannot start child process');
    }
    $stdout = (string)stream_get_contents($pipes[1]);
    $stderr = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    return [$status, $stdout, $stderr];
}

$appRoot = option($argv, '--app-root', dirname(__DIR__));
$dataDir = option($argv, '--data', dirname(__DIR__) . '/data');

if (in_array('--child-get-db', $argv, true)) {
    require_once $appRoot . '/config/database.php';
    get_db();
    echo "CHILD-GOT-DB\n";
    exit(0);
}

$work = sys_get_temp_dir() . '/check-json-db-' . bin2hex(random_bytes(6));
if (!mkdir($work, 0700, true)) {
    fail("cannot create {$work}");
}
$GLOBALS['check_work_dir'] = $work;
$dbPath = $work . '/check.sqlite';
putenv('GAD_JSON_DATA_DIR=' . $dataDir);
putenv('GAD_JSON_DB_PATH=' . $dbPath);
putenv('GAD_DATA_DRIVER=json');

try {
    require_once $appRoot . '/config/database.php';

    $pdo = get_db();
    $counts = [];
    foreach (EXPECTED_COUNTS as $table => $expected) {
        $actual = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        $counts[$table] = $actual;
        if ($actual !== $expected) {
            fail("{$table}={$actual}");
        }
    }

    $violations = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
    if ($violations !== []) {
        fail('fk_violations=' . count($violations));
    }

    clearstatcache();
    $mtimeBefore = filemtime($dbPath);
    json_db_open();
    clearstatcache();
    if (filemtime($dbPath) !== $mtimeBefore) {
        fail('reuse');
    }

    $row = $pdo->query('SELECT * FROM barangays LIMIT 1')->fetch();
    if (!is_array($row) || array_filter(array_keys($row), 'is_int') !== []) {
        fail('fetch_assoc');
    }

    $badData = $work . '/data-bad';
    mkdir($badData, 0700);
    foreach (glob($dataDir . '/*.json') ?: [] as $file) {
        copy($file, $badData . '/' . basename($file));
    }
    $usersFile = $badData . '/users.json';
    file_put_contents($usersFile, substr((string)file_get_contents($usersFile), 0, 40));
    [$status, $stdout, $stderr] = run_child($appRoot, $badData, $work . '/bad.sqlite');
    $fatal = $status === 255
        || str_contains($stdout . $stderr, 'Fatal error')
        || str_contains($stdout . $stderr, 'Stack trace');
    if ($fatal || !str_contains($stdout, 'Database connection error') || !str_contains($stdout, 'users.json')) {
        fail('bad_json=' . ($fatal ? 'fatal' : 'unrendered'));
    }

    echo 'OK users=' . $counts['users']
        . ' barangays=' . $counts['barangays']
        . ' departments=' . $counts['departments']
        . ' gad_categories=' . $counts['gad_categories']
        . ' gad_subcategories=' . $counts['gad_subcategories']
        . ' fk_violations=0 reuse=yes fetch_assoc=yes bad_json=rendered' . "\n";
} finally {
    remove_tree($work);
}

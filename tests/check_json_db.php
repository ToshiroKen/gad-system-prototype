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
    'gad_records' => 6560,
    'internal_office_records' => 50,
    'drrm_events' => 5,
    'drrm_records' => 376,
    'upload_batches' => 8,
    'audit_logs' => 30,
];

/** Barangays each event affected; drrm_records = 8 indicators x the sum of these (47 x 8 = 376). */
const EXPECTED_EVENT_BARANGAYS = [1 => 18, 2 => 7, 3 => 8, 4 => 8, 5 => 6];

const DRRM_AGE_ROWS = "'Evacuated Children (0-17 yrs)','Evacuated Adults (18-59 yrs)','Evacuated Senior Citizens (60+ yrs)'";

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

/** Fails with "<label>" or "<label> <id columns>" when the query returns a row. */
function expect_no_rows(PDO $pdo, string $label, string $sql): void
{
    $row = $pdo->query($sql)->fetch();
    if (is_array($row)) {
        $detail = '';
        foreach ($row as $key => $value) {
            $detail .= " {$key}={$value}";
        }
        fail($label . $detail);
    }
}

function check_record_realism(PDO $pdo): void
{
    $sexColumns = ['male_count', 'female_count', 'non_binary_count'];

    expect_no_rows($pdo, 'female_only row', "
        SELECT r.id FROM gad_records r
        JOIN gad_subcategories s ON s.id = r.subcategory_id
        WHERE s.sex_mode = 'female_only' AND (r.male_count <> 0 OR r.non_binary_count <> 0)
        LIMIT 1
    ");
    expect_no_rows($pdo, 'gad_records coverage', "
        SELECT calendar_year FROM gad_records GROUP BY calendar_year
        HAVING COUNT(*) <> 3280 OR COUNT(DISTINCT barangay_id) <> 40 OR COUNT(DISTINCT subcategory_id) <> 82
        LIMIT 1
    ");
    expect_no_rows($pdo, 'year trend 2025 above 2026', "
        SELECT a.id FROM gad_records a
        JOIN gad_records b ON b.barangay_id = a.barangay_id AND b.subcategory_id = a.subcategory_id
            AND b.calendar_year = 2026 AND b.reporting_period = a.reporting_period
        WHERE a.calendar_year = 2025
          AND (a.male_count > b.male_count OR a.female_count > b.female_count OR a.non_binary_count > b.non_binary_count)
        LIMIT 1
    ");

    foreach (['gad_records', 'drrm_records'] as $table) {
        $shownColumns = [...$sexColumns, 'total_count'];
        $roundTest = implode(' OR ', array_map(
            static fn (string $column): string => "({$column} > 100 AND {$column} % 100 = 0)",
            $shownColumns
        ));
        expect_no_rows($pdo, "round number in {$table}", "SELECT id FROM {$table} WHERE {$roundTest} LIMIT 1");

        $negativeTest = implode(' OR ', array_map(
            static fn (string $column): string => "{$column} < 0",
            $shownColumns
        ));
        expect_no_rows($pdo, "negative count in {$table}", "SELECT id FROM {$table} WHERE {$negativeTest} LIMIT 1");
    }
    expect_no_rows($pdo, 'negative count in internal_office_records', '
        SELECT id FROM internal_office_records
        WHERE grand_male < 0 OR grand_female < 0 OR grand_nb < 0 OR grand_total < 0 LIMIT 1
    ');

    expect_no_rows($pdo, 'drrm indicators per barangay event', "
        SELECT event_id, barangay_id FROM drrm_records GROUP BY event_id, barangay_id
        HAVING COUNT(*) <> 8 OR COUNT(DISTINCT indicator_name) <> 8
        LIMIT 1
    ");
    $ageSums = implode(' OR ', array_map(
        static fn (string $column): string => "SUM(CASE WHEN indicator_name = 'Total Evacuees' THEN {$column} END)
            <> SUM(CASE WHEN indicator_name IN (" . DRRM_AGE_ROWS . ") THEN {$column} END)",
        $sexColumns
    ));
    expect_no_rows($pdo, 'drrm age groups differ from total evacuees', "
        SELECT event_id, barangay_id FROM drrm_records GROUP BY event_id, barangay_id
        HAVING {$ageSums}
        LIMIT 1
    ");
    expect_no_rows($pdo, 'drrm pwd above total evacuees', "
        SELECT event_id, barangay_id FROM drrm_records GROUP BY event_id, barangay_id
        HAVING SUM(CASE WHEN indicator_name = 'Evacuated PWDs' THEN total_count END)
             > SUM(CASE WHEN indicator_name = 'Total Evacuees' THEN total_count END)
        LIMIT 1
    ");
    expect_no_rows($pdo, 'drrm relief above households', "
        SELECT d.event_id, d.barangay_id FROM drrm_records d
        JOIN gad_records g ON g.barangay_id = d.barangay_id AND g.calendar_year = 2026
        JOIN gad_subcategories s ON s.id = g.subcategory_id AND s.name = 'Household Heads'
        WHERE d.indicator_group = 'RELIEF & RECOVERY (BY HH HEAD SEX)' AND d.total_count > g.total_count
        LIMIT 1
    ");
    $affected = $pdo->query('SELECT event_id, COUNT(DISTINCT barangay_id) AS barangays FROM drrm_records GROUP BY event_id ORDER BY event_id')
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach (EXPECTED_EVENT_BARANGAYS as $eventId => $expected) {
        $actual = (int)($affected[$eventId] ?? 0);
        if ($actual !== $expected) {
            fail("drrm event={$eventId} barangays={$actual}");
        }
    }
    expect_no_rows($pdo, 'drrm evacuees out of line with population', "
        SELECT d.event_id, d.barangay_id FROM drrm_records d
        JOIN gad_records g ON g.barangay_id = d.barangay_id AND g.calendar_year = 2026
        JOIN gad_subcategories s ON s.id = g.subcategory_id AND s.name = 'Total Population'
        WHERE d.indicator_name = 'Total Evacuees'
          AND (d.total_count > g.total_count * 0.15 OR d.total_count < g.total_count * 0.004)
        LIMIT 1
    ");
    expect_no_rows($pdo, 'drrm event remarks not marked Sample', "
        SELECT id FROM drrm_events WHERE remarks NOT LIKE 'Sample:%' OR remarks IS NULL LIMIT 1
    ");
    expect_no_rows($pdo, 'drrm event without records', "
        SELECT e.id FROM drrm_events e
        WHERE NOT EXISTS (SELECT 1 FROM drrm_records r WHERE r.event_id = e.id) LIMIT 1
    ");

    expect_no_rows($pdo, 'elective seats outside CMO VMO SP', "
        SELECT department_id FROM internal_office_records
        WHERE elective_male + elective_female + elective_nb > 0 AND department_id NOT IN (1, 2, 5)
        LIMIT 1
    ");
    expect_no_rows($pdo, 'health office not female-majority', "
        SELECT department_id FROM internal_office_records
        WHERE department_id IN (19, 20) AND grand_female <= grand_male
        LIMIT 1
    ");
    expect_no_rows($pdo, 'audit log user', "
        SELECT id FROM audit_logs WHERE username NOT IN ('admin', 'staff') OR user_id IS NULL LIMIT 1
    ");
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

    check_record_realism($pdo);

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
        . ' gad_records=' . $counts['gad_records']
        . ' internal_office_records=' . $counts['internal_office_records']
        . ' drrm_events=' . $counts['drrm_events']
        . ' drrm_records=' . $counts['drrm_records']
        . ' upload_batches=' . $counts['upload_batches']
        . ' audit_logs=' . $counts['audit_logs']
        . ' fk_violations=0 reuse=yes fetch_assoc=yes realism=ok bad_json=rendered' . "\n";
} finally {
    remove_tree($work);
}

<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * End-to-end smoke test against a running GAD system, over plain HTTP.
 *
 * Usage: php tests/smoke.php <baseUrl> --driver json|mysql [--readonly-plus-one]
 *
 * --driver says which engine the target runs. It decides what the six demo-locked actions
 * (user create, toggle_active, update_role, reset_password; cleanup_sample_data; JSON restore) must do:
 *   json  -> each returns HTTP 403 with demo_locked, and the users and backup counts do not change
 *   mysql -> each succeeds (run it only against a disposable database: it ends with the cleanup)
 * --readonly-plus-one: logins, every GET, one `records` upsert and one DRRM `save_record`. It calls
 * none of the locked actions and deletes nothing.
 *
 * Prints "OK <check>" or "FAIL <check> -- <detail>" per check. Exit 0 when all pass, 1 otherwise.
 * Uses PHP streams only (no curl extension).
 */

require_once dirname(__DIR__) . '/includes/xlsx_reader.php';
require_once dirname(__DIR__) . '/includes/template_registry.php';

const ADMIN_USER = 'admin';
const ADMIN_PASS = 'LegazpiGAD@2026';
const STAFF_USER = 'staff';
const STAFF_PASS = 'StaffGAD@2026';
const VIEWER_USER = 'viewer';
const VIEWER_PASS = 'ViewerGAD@2026';
const MANUAL_YEAR = 2031;
const UPLOAD_YEAR = 2030;
const REPORT_YEAR = 2026;

final class Check
{
    public static int $passed = 0;
    public static int $failed = 0;

    public static function that(string $name, bool $condition, string $detail = ''): bool
    {
        if ($condition) {
            self::$passed++;
            echo "OK   {$name}\n";
            return true;
        }
        self::$failed++;
        echo "FAIL {$name}" . ($detail !== '' ? " -- {$detail}" : '') . "\n";
        return false;
    }
}

final class Http
{
    /** @var array<string, string> */
    private array $cookies = [];
    public string $csrf = '';

    public function __construct(private string $base)
    {
    }

    /**
     * @param list<string> $headers
     * @return array{status: int, headers: array<string, string>, body: string, type: string, data: array<mixed>}
     */
    public function request(string $method, string $path, array $headers = [], ?string $body = null): array
    {
        $lines = $headers;
        if ($this->cookies !== []) {
            $pairs = [];
            foreach ($this->cookies as $name => $value) {
                $pairs[] = "{$name}={$value}";
            }
            $lines[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $http = [
            'method' => $method,
            'header' => implode("\r\n", $lines),
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 180,
        ];
        if ($body !== null) {
            $http['content'] = $body;
        }
        $raw = @file_get_contents($this->base . $path, false, stream_context_create(['http' => $http]));
        $responseHeaders = function_exists('http_get_last_response_headers')
            ? (http_get_last_response_headers() ?? [])
            : ($http_response_header ?? []);

        $status = 0;
        $parsed = [];
        $setCookies = [];
        foreach ($responseHeaders as $line) {
            if (str_starts_with($line, 'HTTP/')) {
                $status = (int)(explode(' ', $line)[1] ?? 0);
                continue;
            }
            $colon = strpos($line, ':');
            if ($colon === false) {
                continue;
            }
            $name = strtolower(trim(substr($line, 0, $colon)));
            $value = trim(substr($line, $colon + 1));
            if ($name === 'set-cookie') {
                $setCookies[] = $value;
            } else {
                $parsed[$name] = $value;
            }
        }
        $this->absorbCookies($setCookies);

        $text = $raw === false ? '' : $raw;
        $type = strtolower($parsed['content-type'] ?? '');
        $data = [];
        if (str_contains($type, 'json')) {
            $decoded = json_decode($text, true);
            $data = is_array($decoded) ? $decoded : [];
        }
        return ['status' => $status, 'headers' => $parsed, 'body' => $text, 'type' => $type, 'data' => $data];
    }

    /** @param list<string> $setCookies */
    private function absorbCookies(array $setCookies): void
    {
        foreach ($setCookies as $cookie) {
            $parts = array_map('trim', explode(';', $cookie));
            $pair = explode('=', array_shift($parts), 2);
            $name = $pair[0];
            $value = $pair[1] ?? '';
            $expired = $value === '' || $value === 'deleted';
            foreach ($parts as $attr) {
                $kv = explode('=', $attr, 2);
                $key = strtolower($kv[0]);
                $val = $kv[1] ?? '';
                if ($key === 'max-age' && (int)$val <= 0) {
                    $expired = true;
                }
                if ($key === 'expires' && ($ts = strtotime($val)) !== false && $ts < time()) {
                    $expired = true;
                }
            }
            if ($expired) {
                unset($this->cookies[$name]);
            } else {
                $this->cookies[$name] = $value;
            }
        }
    }

    /** @return array{status: int, headers: array<string, string>, body: string, type: string, data: array<mixed>} */
    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /**
     * @param array<mixed> $payload
     * @return array{status: int, headers: array<string, string>, body: string, type: string, data: array<mixed>}
     */
    public function send(string $method, string $path, array $payload = []): array
    {
        return $this->request(
            $method,
            $path,
            ['Content-Type: application/json', 'Accept: application/json', 'X-CSRF-Token: ' . $this->csrf],
            json_encode($payload, JSON_THROW_ON_ERROR)
        );
    }

    /**
     * @param array<string, string> $fields
     * @return array{status: int, headers: array<string, string>, body: string, type: string, data: array<mixed>}
     */
    public function upload(string $path, array $fields, string $fileField, string $fileName, string $content, string $mime): array
    {
        $boundary = '----gadsmoke' . bin2hex(random_bytes(8));
        $body = '';
        foreach ($fields as $name => $value) {
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\n{$value}\r\n";
        }
        $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$fileField}\"; filename=\"{$fileName}\"\r\n"
            . "Content-Type: {$mime}\r\n\r\n{$content}\r\n--{$boundary}--\r\n";
        return $this->request(
            'POST',
            $path,
            ["Content-Type: multipart/form-data; boundary={$boundary}", 'Accept: application/json', 'X-CSRF-Token: ' . $this->csrf],
            $body
        );
    }
}

/** @return array{0: Http, 1: array{status: int, headers: array<string, string>, body: string, type: string, data: array<mixed>}} */
function login_as(string $base, string $user, string $pass): array
{
    $client = new Http($base);
    $boot = $client->get('/api/auth.php');
    $client->csrf = (string)($boot['data']['csrf_token'] ?? '');
    $res = $client->send('POST', '/api/auth.php', ['action' => 'login', 'username' => $user, 'password' => $pass]);
    if ($res['status'] === 200 && ($res['data']['ok'] ?? false) === true) {
        $client->csrf = (string)($res['data']['csrf_token'] ?? $client->csrf);
    }
    return [$client, $res];
}

/** @return array<mixed> */
function get_json(Http $client, string $path, string $label): array
{
    $res = $client->get($path);
    $ok = $res['status'] === 200 && ($res['data']['ok'] ?? false) === true;
    Check::that("GET {$label}", $ok, "status {$res['status']} " . substr($res['body'], 0, 160));
    return $res['data'];
}

function csv_rows(string $body): array
{
    $body = preg_replace('/^\xEF\xBB\xBF/', '', $body) ?? $body;
    $handle = fopen('php://memory', 'w+b');
    fwrite($handle, $body);
    rewind($handle);
    $rows = [];
    while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
        $rows[] = $row;
    }
    fclose($handle);
    return $rows;
}

/** @return array<mixed> first sheet of an xlsx binary, 1-based rows and columns */
function xlsx_first_sheet(string $binary): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'gadsmoke');
    file_put_contents($tmp, $binary);
    try {
        $sheets = read_xlsx_sheets($tmp);
    } finally {
        unlink($tmp);
    }
    $first = reset($sheets);
    return is_array($first) ? $first : [];
}

/** Template xlsx -> CSV with valid non-negative numbers in every data cell. */
function filled_csv(string $xlsx, string $code, ?string $badCell = null): string
{
    $sheet = xlsx_first_sheet($xlsx);
    $firstDataRow = $code === '01.1' ? 4 : 8;
    $firstDataCol = $code === '01.1' ? 3 : 2;
    $maxRow = max(array_keys($sheet));
    $maxCol = max(array_map(static fn (array $cells): int => max(array_keys($cells)), $sheet));
    $out = fopen('php://memory', 'w+b');
    for ($r = 1; $r <= $maxRow; $r++) {
        $line = [];
        for ($c = 1; $c <= $maxCol; $c++) {
            $value = $sheet[$r][$c] ?? '';
            if ($r >= $firstDataRow && $c >= $firstDataCol) {
                $value = (string)((($r * 7 + $c * 3) % 9) + 1);
                if ($badCell !== null && $r === $firstDataRow && $c === $firstDataCol) {
                    $value = $badCell;
                }
            }
            $line[] = $value;
        }
        fputcsv($out, $line, ',', '"', '\\');
    }
    rewind($out);
    $csv = (string)stream_get_contents($out);
    fclose($out);
    return $csv;
}

/** @return array<mixed> */
function data_file(string $table): array
{
    $decoded = json_decode((string)file_get_contents(dirname(__DIR__) . "/data/{$table}.json"), true);
    return is_array($decoded) ? $decoded : [];
}

/** @param array<mixed> $stats */
function stats_line(array $stats): string
{
    return json_encode($stats, JSON_THROW_ON_ERROR);
}

function sql_first_row_at(array $rows, string $key, string $value): ?array
{
    foreach ($rows as $row) {
        if (is_array($row) && (string)($row[$key] ?? '') === $value) {
            return $row;
        }
    }
    return null;
}

// ---------------------------------------------------------------------------
// Arguments
// ---------------------------------------------------------------------------
$args = array_slice($argv, 1);
$base = '';
$driver = '';
$readonlyPlusOne = false;
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--driver') {
        $driver = $args[++$i] ?? '';
    } elseif ($args[$i] === '--readonly-plus-one') {
        $readonlyPlusOne = true;
    } elseif ($base === '' && !str_starts_with($args[$i], '--')) {
        $base = rtrim($args[$i], '/');
    }
}
if ($base === '' || !in_array($driver, ['json', 'mysql'], true)) {
    fwrite(STDERR, "Usage: php tests/smoke.php <baseUrl> --driver json|mysql [--readonly-plus-one]\n");
    exit(2);
}
$isJson = $driver === 'json';
echo "smoke target={$base} driver={$driver}" . ($readonlyPlusOne ? ' mode=readonly-plus-one' : ' mode=full') . "\n";

// ---------------------------------------------------------------------------
// 1. Public surface
// ---------------------------------------------------------------------------
$anon = new Http($base);
$home = $anon->get('/');
Check::that('GET / serves the login page', $home['status'] === 200 && str_contains($home['body'], 'id="loginForm"'), "status {$home['status']}");
$auth0 = $anon->get('/api/auth.php');
Check::that('GET api/auth.php signed out', ($auth0['data']['authenticated'] ?? null) === false && ($auth0['data']['csrf_token'] ?? '') !== '');
$noLogin = $anon->get('/repository.php');
Check::that('GET repository.php signed out redirects to the login page', $noLogin['status'] === 302 && str_contains($noLogin['headers']['location'] ?? '', 'index.php'), "status {$noLogin['status']}");
$noApi = $anon->get('/api/dashboard.php');
Check::that('GET api/dashboard.php signed out is 401', $noApi['status'] === 401);

if ($isJson) {
    $health = $anon->get('/healthz');
    Check::that('GET /healthz', $health['status'] === 200 && trim($health['body']) === 'ok');
    foreach (['/config/config.php', '/data/users.json', '/includes/auth.php', '/api/vercel.php', '/database/schema.sqlite.sql', '/tools/generate_sample_data.php', '/tests/smoke.php'] as $leak) {
        $res = $anon->get($leak);
        Check::that("no source or data served at {$leak}", $res['status'] === 404 && !str_contains($res['body'], '<?php') && !str_contains($res['body'], 'password_hash'), "status {$res['status']}");
    }
}

// ---------------------------------------------------------------------------
// 2. Logins for every role
// ---------------------------------------------------------------------------
[$admin, $adminLogin] = login_as($base, ADMIN_USER, ADMIN_PASS);
if (!Check::that('login admin', $adminLogin['status'] === 200 && ($adminLogin['data']['user']['role'] ?? '') === 'admin', "status {$adminLogin['status']} " . substr($adminLogin['body'], 0, 200))) {
    echo "smoke: admin login failed, nothing else can run\n";
    echo 'SMOKE driver=' . $driver . ' passed=' . Check::$passed . ' failed=' . Check::$failed . "\n";
    exit(1);
}
[$staff, $staffLogin] = login_as($base, STAFF_USER, STAFF_PASS);
Check::that('login staff', $staffLogin['status'] === 200 && ($staffLogin['data']['user']['role'] ?? '') === 'staff', "status {$staffLogin['status']}");
[$viewer, $viewerLogin] = login_as($base, VIEWER_USER, VIEWER_PASS);
Check::that('login viewer', $viewerLogin['status'] === 200 && ($viewerLogin['data']['user']['role'] ?? '') === 'viewer', "status {$viewerLogin['status']}");
$me = $admin->get('/api/auth.php');
Check::that('session holds after login', ($me['data']['authenticated'] ?? false) === true && ($me['data']['user']['username'] ?? '') === 'admin');

if (!$readonlyPlusOne) {
    [, $wrong] = login_as($base, ADMIN_USER, 'not-the-password');
    Check::that('login wrong password is 401', $wrong['status'] === 401);
    [, $empty] = login_as($base, '', '');
    Check::that('login empty fields is 422', $empty['status'] === 422);
    $noCsrf = (new Http($base))->send('POST', '/api/auth.php', ['action' => 'login', 'username' => ADMIN_USER, 'password' => ADMIN_PASS]);
    Check::that('login without a CSRF token is 403', $noCsrf['status'] === 403);
}

// ---------------------------------------------------------------------------
// 3. Every page and every GET endpoint, as admin
// ---------------------------------------------------------------------------
foreach (['index.php', 'repository.php', 'upload.php', 'drrm.php', 'internal_office.php', 'reports.php', 'admin.php'] as $page) {
    $res = $admin->get("/{$page}");
    Check::that("GET page {$page} (admin)", $res['status'] === 200 && str_contains($res['body'], 'name="csrf-token"'), "status {$res['status']}");
}
$adminPage = $admin->get('/admin.php');
$newUserDisabled = preg_match('/id="newUserBtn"[^>]*\sdisabled/', $adminPage['body']) === 1;
$cleanupDisabled = preg_match('/id="openCleanupBtn"[^>]*\sdisabled/', $adminPage['body']) === 1;
Check::that('admin page: demo lock ' . ($isJson ? 'ON (#newUserBtn and #openCleanupBtn disabled)' : 'OFF (both enabled)'), $isJson ? ($newUserDisabled && $cleanupDisabled) : (!$newUserDisabled && !$cleanupDisabled));

$dash = get_json($admin, '/api/dashboard.php?year=' . REPORT_YEAR, 'api/dashboard.php');
Check::that('dashboard has KPI and category blocks', isset($dash['repository_kpi'], $dash['category_breakdown'], $dash['drrm_summary'], $dash['internal_office_summary']));
$meta = get_json($admin, '/api/records.php?meta=1', 'api/records.php?meta=1');
$barangays = $meta['barangays'] ?? [];
$subcategories = $meta['subcategories'] ?? [];
Check::that('reference data: 40 barangays and 82 sub-categories', count($barangays) === 40 && count($subcategories) === 82, 'barangays=' . count($barangays) . ' subcategories=' . count($subcategories));
$list = get_json($admin, '/api/records.php', 'api/records.php list');
if ($isJson) {
    $fileRows = count(data_file('gad_records'));
    Check::that('records total equals data/gad_records.json', ($list['pagination']['total_rows'] ?? -1) === $fileRows, 'api=' . ($list['pagination']['total_rows'] ?? 'none') . " file={$fileRows}");
}
get_json($admin, '/api/records.php?category=02&per_page=10&page=2', 'api/records.php category filter and page 2');
get_json($admin, '/api/records.php?q=Barangay', 'api/records.php search');
$drrm = get_json($admin, '/api/drrm.php', 'api/drrm.php');
$events = $drrm['events'] ?? [];
if ($isJson) {
    Check::that('DRRM events equal data/drrm_events.json', count($events) === count(data_file('drrm_events')), 'api=' . count($events));
}
$office = get_json($admin, '/api/internal_office.php?year=' . MANUAL_YEAR, 'api/internal_office.php');
$departments = $office['rows'] ?? [];
Check::that('internal office lists 25 departments', count($departments) === 25, 'rows=' . count($departments));
$usersList = get_json($admin, '/api/users.php', 'api/users.php');
$auditBefore = get_json($admin, '/api/backup.php', 'api/backup.php audit and stats');
$uploadList = get_json($admin, '/api/upload.php', 'api/upload.php list');
$templateCodes = array_map(static fn (array $t): string => (string)$t['code'], $uploadList['templates'] ?? []);
Check::that('upload lists the 12 templates', count($templateCodes) === 12, 'templates=' . count($templateCodes));

// ---------------------------------------------------------------------------
// 4. Role boundaries
// ---------------------------------------------------------------------------
foreach (['repository.php', 'drrm.php', 'internal_office.php', 'reports.php', 'index.php'] as $page) {
    $res = $viewer->get("/{$page}");
    Check::that("GET page {$page} (viewer)", $res['status'] === 200, "status {$res['status']}");
}
Check::that('viewer cannot open upload.php', $viewer->get('/upload.php')['status'] === 403);
Check::that('viewer cannot open admin.php', $viewer->get('/admin.php')['status'] === 403);
Check::that('staff can open upload.php', $staff->get('/upload.php')['status'] === 200);
Check::that('staff cannot open admin.php', $staff->get('/admin.php')['status'] === 403);
Check::that('staff GET api/users.php is 403', $staff->get('/api/users.php')['status'] === 403);
Check::that('staff GET api/backup.php is 403', $staff->get('/api/backup.php')['status'] === 403);
Check::that('viewer GET dashboard is 200', $viewer->get('/api/dashboard.php')['status'] === 200);
Check::that('viewer GET reports is 200', $viewer->get('/api/reports.php?type=executive_summary')['status'] === 200);

$firstBarangay = (int)($barangays[0]['id'] ?? 1);
$secondBarangay = (int)($barangays[1]['id'] ?? 2);
$firstSub = null;
foreach ($subcategories as $sub) {
    if (($sub['sex_mode'] ?? '') === 'mfn') {
        $firstSub = $sub;
        break;
    }
}
$subId = (int)($firstSub['id'] ?? 1);
$indicators = get_drrm_indicators();
$indicatorName = $indicators[0]['name'];

$viewerWrite = $viewer->send('POST', '/api/records.php', ['barangay_id' => $firstBarangay, 'subcategory_id' => $subId, 'calendar_year' => MANUAL_YEAR, 'male_count' => 1]);
Check::that('viewer cannot write records (403)', $viewerWrite['status'] === 403);
Check::that('viewer cannot write DRRM (403)', $viewer->send('POST', '/api/drrm.php', ['action' => 'save_record'])['status'] === 403);

// ---------------------------------------------------------------------------
// readonly-plus-one: one records upsert and one DRRM save_record, then the GET sweep only
// ---------------------------------------------------------------------------
if ($readonlyPlusOne) {
    $one = $staff->send('POST', '/api/records.php', [
        'barangay_id' => $firstBarangay, 'subcategory_id' => $subId, 'calendar_year' => REPORT_YEAR,
        'reporting_period' => 'Annual', 'male_count' => 12, 'female_count' => 34, 'non_binary_count' => 0,
    ]);
    Check::that('records upsert (staff)', $one['status'] === 200 && ($one['data']['ok'] ?? false) === true, "status {$one['status']} " . substr($one['body'], 0, 160));
    $eventId = (int)($events[0]['id'] ?? 0);
    Check::that('a DRRM event exists to write to', $eventId > 0);
    $two = $staff->send('POST', '/api/drrm.php', [
        'action' => 'save_record', 'event_id' => $eventId, 'barangay_id' => $firstBarangay,
        'indicator_name' => $indicatorName, 'male_count' => 5, 'female_count' => 6, 'non_binary_count' => 0,
    ]);
    Check::that('DRRM save_record (staff)', $two['status'] === 200 && ($two['data']['ok'] ?? false) === true, "status {$two['status']} " . substr($two['body'], 0, 160));
}

// ---------------------------------------------------------------------------
// 5. Writes (full mode)
// ---------------------------------------------------------------------------
if (!$readonlyPlusOne) {
    $recordPath = '/api/records.php?barangay_id=' . $firstBarangay . '&subcategory_id=' . $subId . '&year=' . MANUAL_YEAR;
    $save1 = $staff->send('POST', '/api/records.php', [
        'barangay_id' => $firstBarangay, 'subcategory_id' => $subId, 'calendar_year' => MANUAL_YEAR,
        'reporting_period' => 'Annual', 'male_count' => 11, 'female_count' => 22, 'non_binary_count' => 1, 'remarks' => 'smoke',
    ]);
    Check::that('records save (staff)', $save1['status'] === 200 && ($save1['data']['ok'] ?? false) === true, substr($save1['body'], 0, 160));
    $save2 = $admin->send('POST', '/api/records.php', [
        'barangay_id' => $firstBarangay, 'subcategory_id' => $subId, 'calendar_year' => MANUAL_YEAR,
        'reporting_period' => 'Annual', 'male_count' => 33, 'female_count' => 44, 'non_binary_count' => 2, 'remarks' => 'smoke again',
    ]);
    Check::that('records save again, same key (admin)', $save2['status'] === 200, substr($save2['body'], 0, 160));
    $afterSave = $admin->get($recordPath);
    $savedRows = $afterSave['data']['rows'] ?? [];
    Check::that('same key twice leaves one row with the latest counts', count($savedRows) === 1 && (int)($savedRows[0]['male_count'] ?? 0) === 33 && (int)($savedRows[0]['female_count'] ?? 0) === 44, 'rows=' . count($savedRows));
    $badCount = $admin->send('POST', '/api/records.php', ['barangay_id' => $firstBarangay, 'subcategory_id' => $subId, 'calendar_year' => MANUAL_YEAR, 'male_count' => -3]);
    Check::that('negative count is rejected (422)', $badCount['status'] === 422);
    $recordId = (int)($savedRows[0]['id'] ?? 0);
    $del = $staff->send('DELETE', '/api/records.php?id=' . $recordId);
    Check::that('records delete (staff)', $recordId > 0 && $del['status'] === 200, "status {$del['status']}");
    Check::that('records delete again is 404', $staff->send('DELETE', '/api/records.php?id=' . $recordId)['status'] === 404);

    // DRRM: event create, update, record upsert twice, batch, invalid input, delete with cascade
    $ev = $staff->send('POST', '/api/drrm.php', ['action' => 'save_event', 'disaster_name' => 'Smoke Test Typhoon', 'disaster_type' => 'Typhoon', 'disaster_date' => '2026-12-01', 'alert_level' => 'Signal 2']);
    $newEventId = (int)($ev['data']['event_id'] ?? 0);
    Check::that('DRRM save_event creates an event', $ev['status'] === 200 && $newEventId > 0, substr($ev['body'], 0, 160));
    $evUp = $staff->send('POST', '/api/drrm.php', ['action' => 'save_event', 'id' => $newEventId, 'disaster_name' => 'Smoke Test Typhoon', 'disaster_type' => 'Typhoon', 'disaster_date' => '2026-12-01', 'alert_level' => 'Signal 2', 'status' => 'Response']);
    Check::that('DRRM save_event updates the same event', $evUp['status'] === 200 && (int)($evUp['data']['event_id'] ?? 0) === $newEventId);
    foreach ([[10, 20, 1], [15, 25, 2]] as $counts) {
        $rec = $staff->send('POST', '/api/drrm.php', ['action' => 'save_record', 'event_id' => $newEventId, 'barangay_id' => $firstBarangay, 'indicator_name' => $indicatorName, 'male_count' => $counts[0], 'female_count' => $counts[1], 'non_binary_count' => $counts[2]]);
        Check::that("DRRM save_record {$counts[0]}/{$counts[1]}/{$counts[2]}", $rec['status'] === 200, substr($rec['body'], 0, 160));
    }
    $batchItems = [];
    foreach (array_slice($indicators, 0, 3) as $ind) {
        $batchItems[$ind['name']] = ['male' => 4, 'female' => 5, 'nb' => 0];
    }
    $batch = $staff->send('POST', '/api/drrm.php', ['action' => 'save_barangay_batch', 'event_id' => $newEventId, 'barangay_id' => $secondBarangay, 'items' => $batchItems]);
    Check::that('DRRM save_barangay_batch (3 indicators)', $batch['status'] === 200, substr($batch['body'], 0, 160));
    $drrmReport = $admin->get('/api/reports.php?type=drrm&event_id=' . $newEventId);
    $drrmRows = $drrmReport['data']['rows'] ?? [];
    $evacRow = null;
    foreach ($drrmRows as $row) {
        if (($row[5] ?? '') === $indicatorName && (int)($row[6] ?? -1) === 15) {
            $evacRow = $row;
        }
    }
    Check::that('DRRM report: 4 rows, record upsert kept one row with the latest counts', count($drrmRows) === 4 && $evacRow !== null, 'rows=' . count($drrmRows));
    Check::that('DRRM invalid indicator is rejected (422)', $staff->send('POST', '/api/drrm.php', ['action' => 'save_record', 'event_id' => $newEventId, 'barangay_id' => $firstBarangay, 'indicator_name' => 'Not An Indicator'])['status'] === 422);
    Check::that('DRRM negative count is rejected (422)', $staff->send('POST', '/api/drrm.php', ['action' => 'save_record', 'event_id' => $newEventId, 'barangay_id' => $firstBarangay, 'indicator_name' => $indicatorName, 'male_count' => -1])['status'] === 422);
    $delEv = $staff->send('DELETE', '/api/drrm.php?event_id=' . $newEventId);
    Check::that('DRRM delete event (staff)', $delEv['status'] === 200);
    $afterDelete = $admin->get('/api/reports.php?type=drrm&event_id=' . $newEventId);
    Check::that('DRRM delete cascades to its records', ($afterDelete['data']['row_count'] ?? -1) === 0, 'rows=' . ($afterDelete['data']['row_count'] ?? 'none'));

    // Internal office: upsert twice
    $deptId = (int)($departments[0]['department_id'] ?? 0);
    foreach ([[3, 4, 0], [7, 8, 1]] as $counts) {
        $io = $staff->send('POST', '/api/internal_office.php', ['department_id' => $deptId, 'calendar_year' => MANUAL_YEAR, 'reporting_period' => 'Annual', 'perm_male' => $counts[0], 'perm_female' => $counts[1], 'perm_nb' => $counts[2]]);
        Check::that("internal office save {$counts[0]}/{$counts[1]}/{$counts[2]}", $io['status'] === 200, substr($io['body'], 0, 160));
    }
    $officeAfter = $admin->get('/api/internal_office.php?year=' . MANUAL_YEAR)['data']['rows'] ?? [];
    $withRecord = array_values(array_filter($officeAfter, static fn (array $r): bool => ($r['record_id'] ?? null) !== null));
    Check::that('internal office twice leaves one record with the latest counts', count($withRecord) === 1 && (int)$withRecord[0]['perm_male'] === 7 && (int)$withRecord[0]['perm_female'] === 8, 'records=' . count($withRecord));
    Check::that('internal office negative count is rejected (422)', $staff->send('POST', '/api/internal_office.php', ['department_id' => $deptId, 'calendar_year' => MANUAL_YEAR, 'perm_male' => -1])['status'] === 422);
}

// ---------------------------------------------------------------------------
// 6. Templates, uploads (full mode), downloads (always)
// ---------------------------------------------------------------------------
$templateBinary = [];
foreach ($templateCodes as $code) {
    $res = $admin->get('/api/upload.php?action=download_template&code=' . rawurlencode($code));
    $isXlsx = $res['status'] === 200 && str_starts_with($res['body'], 'PK') && str_contains($res['type'], 'spreadsheetml');
    $sheet = $isXlsx ? xlsx_first_sheet($res['body']) : [];
    Check::that("template {$code} downloads as a readable xlsx", $isXlsx && count($sheet) >= 4, "status {$res['status']} rows=" . count($sheet));
    $templateBinary[$code] = $res['body'];
}
Check::that('unknown template code is 404', $admin->get('/api/upload.php?action=download_template&code=ZZ')['status'] === 404);

if (!$readonlyPlusOne) {
    foreach ($templateCodes as $code) {
        $zero = $staff->upload('/api/upload.php', ['template_code' => $code, 'calendar_year' => (string)UPLOAD_YEAR, 'reporting_period' => 'Annual', 'mode' => 'validate'], 'file', "template_{$code}.xlsx", $templateBinary[$code], 'application/octet-stream');
        Check::that("validate the untouched xlsx template {$code}", $zero['status'] === 200 && ($zero['data']['ready_to_commit'] ?? false) === true && ($zero['data']['error_count'] ?? -1) === 0, substr($zero['body'], 0, 200));
    }
    $badCsv = filled_csv($templateBinary['02'], '02', 'abc');
    $bad = $staff->upload('/api/upload.php', ['template_code' => '02', 'calendar_year' => (string)UPLOAD_YEAR, 'reporting_period' => 'Annual', 'mode' => 'validate'], 'file', 'smoke_bad.csv', $badCsv, 'text/csv');
    Check::that('validate a csv with a non-numeric cell: errors listed, not ready to commit', ($bad['data']['error_count'] ?? 0) >= 1 && ($bad['data']['ready_to_commit'] ?? true) === false, substr($bad['body'], 0, 200));
    Check::that('unsupported file type is rejected (422)', $staff->upload('/api/upload.php', ['template_code' => '02', 'mode' => 'validate'], 'file', 'x.txt', 'hello', 'text/plain')['status'] === 422);
    Check::that('viewer cannot commit an upload (403)', $viewer->upload('/api/upload.php', ['template_code' => '02', 'mode' => 'commit'], 'file', 'x.csv', "a\n", 'text/csv')['status'] === 403);

    foreach (['02', '01.1', '10'] as $code) {
        $csv = filled_csv($templateBinary[$code], $code);
        $name = 'smoke_' . str_replace('.', '_', $code) . '.csv';
        $fields = ['template_code' => $code, 'calendar_year' => (string)UPLOAD_YEAR, 'reporting_period' => 'Annual'];
        $validate = $staff->upload('/api/upload.php', $fields + ['mode' => 'validate'], 'file', $name, $csv, 'text/csv');
        $ready = ($validate['data']['ready_to_commit'] ?? false) === true && ($validate['data']['error_count'] ?? -1) === 0;
        Check::that("upload {$code}: validate the filled csv", $ready, substr($validate['body'], 0, 240));
        $commit = $staff->upload('/api/upload.php', $fields + ['mode' => 'commit'], 'file', $name, $csv, 'text/csv');
        $imported = (int)($commit['data']['imported_entries'] ?? 0);
        Check::that("upload {$code}: commit imports entries", $commit['status'] === 200 && $imported > 0, substr($commit['body'], 0, 240));
        $batches = $admin->get('/api/upload.php')['data']['batches'] ?? [];
        $batch = sql_first_row_at($batches, 'file_name', $name);
        Check::that("upload {$code}: batch is listed as imported with the same entry count", $batch !== null && ($batch['status'] ?? '') === 'imported' && (int)($batch['valid_rows_imported'] ?? -1) === $imported, 'batch=' . json_encode($batch));
    }
    $importedEvent = null;
    foreach ($admin->get('/api/drrm.php')['data']['events'] ?? [] as $event) {
        if (str_contains((string)($event['remarks'] ?? ''), 'smoke_10.csv')) {
            $importedEvent = $event;
        }
    }
    Check::that('upload 10: the DRRM event was created', $importedEvent !== null);
    if ($importedEvent !== null) {
        $delImported = $admin->send('DELETE', '/api/drrm.php?event_id=' . (int)$importedEvent['id']);
        Check::that('delete the imported DRRM event', $delImported['status'] === 200);
    }
}

// ---------------------------------------------------------------------------
// 7. Reports and exports
// ---------------------------------------------------------------------------
foreach (['repository', 'internal_office', 'drrm', 'executive_summary'] as $type) {
    $json = $admin->get("/api/reports.php?type={$type}&year=" . REPORT_YEAR . '&format=json');
    Check::that("report {$type} json has rows", ($json['data']['ok'] ?? false) === true && ($json['data']['row_count'] ?? 0) >= 1, 'row_count=' . ($json['data']['row_count'] ?? 'none'));
    $csvRes = $admin->get("/api/reports.php?type={$type}&year=" . REPORT_YEAR . '&format=csv');
    $rows = csv_rows($csvRes['body']);
    $header = $rows[3] ?? [];
    $dataRows = array_slice($rows, 4);
    $widthOk = $header !== [] && count($dataRows) >= 1 && count(array_filter($dataRows, static fn (array $r): bool => count($r) === count($header))) === count($dataRows);
    Check::that("report {$type} csv: header and every row have the same width", $csvRes['status'] === 200 && str_contains($csvRes['type'], 'csv') && $widthOk, 'rows=' . count($dataRows) . ' width=' . count($header));
    $xlsxRes = $admin->get("/api/reports.php?type={$type}&year=" . REPORT_YEAR . '&format=xlsx');
    $xlsxRows = $xlsxRes['status'] === 200 && str_starts_with($xlsxRes['body'], 'PK') ? xlsx_first_sheet($xlsxRes['body']) : [];
    Check::that("report {$type} xlsx opens and has rows", count($xlsxRows) >= 4, 'rows=' . count($xlsxRows));
}
$exec = $admin->get('/api/reports.php?type=executive_summary&year=' . REPORT_YEAR)['data']['rows'] ?? [];
Check::that('executive summary labels read "<code> - <name>"', isset($exec[0][0]) && preg_match('/^\d{2}[AB]? - \S/', (string)$exec[0][0]) === 1, 'first=' . json_encode($exec[0][0] ?? null));
$repoCsv = $admin->get('/api/reports.php?type=repository&category=02&format=json');
Check::that('repository report filters by category', ($repoCsv['data']['ok'] ?? false) === true);

$dlJson = $admin->get('/api/backup.php?action=download_json');
$dump = json_decode($dlJson['body'], true);
Check::that('backup download_json is a valid dump with all tables', $dlJson['status'] === 200 && is_array($dump) && count($dump['tables'] ?? []) === 9, 'status ' . $dlJson['status']);
$dlSql = $admin->get('/api/backup.php?action=download_sql');
$numericColumns = preg_match_all('/REPLACE INTO `[a-z_]+` \(`[^)]*`\d+`/', $dlSql['body']);
Check::that('backup download_sql has REPLACE statements and no numeric column names', $dlSql['status'] === 200 && str_contains($dlSql['body'], 'REPLACE INTO') && $numericColumns === 0, "numeric={$numericColumns}");

// ---------------------------------------------------------------------------
// 8. Audit privacy on the demo (E7) and the demo lock
// ---------------------------------------------------------------------------
if (!$readonlyPlusOne) {
    $probe = 'e7probe' . bin2hex(random_bytes(3));
    [, $badLogin] = login_as($base, $probe, 'whatever-password');
    Check::that('bad login is 401', $badLogin['status'] === 401);
    $audit = $admin->get('/api/backup.php');
    $logs = $audit['data']['logs'] ?? [];
    $failedRow = null;
    $successRow = null;
    foreach ($logs as $row) {
        if ($failedRow === null && ($row['action'] ?? '') === 'LOGIN_FAILED') {
            $failedRow = $row;
        }
        if ($successRow === null && ($row['action'] ?? '') === 'LOGIN_SUCCESS' && ($row['username'] ?? '') === 'admin') {
            $successRow = $row;
        }
    }
    if ($isJson) {
        Check::that('E7: the audit list never contains the typed username', !str_contains($audit['body'], $probe));
        $nullIp = static fn (?array $r): bool => $r !== null && array_key_exists('ip_address', $r) && $r['ip_address'] === null;
        Check::that('E7: the failed-login row has no typed username and a null ip_address', $nullIp($failedRow) && str_contains((string)($failedRow['details'] ?? ''), 'withheld'), 'row=' . json_encode($failedRow));
        Check::that('E7: a successful login stores a null ip_address', $nullIp($successRow), 'row=' . json_encode($successRow));
    } else {
        Check::that('MySQL path unchanged: the failed-login row keeps the typed username and the client ip', $failedRow !== null && str_contains((string)($failedRow['details'] ?? ''), $probe) && ($failedRow['ip_address'] ?? null) !== null, 'row=' . json_encode($failedRow));
    }
}

$countsNow = static fn (array $d): string => stats_line($d['stats'] ?? []);
$userFingerprint = static function (array $users): string {
    return json_encode(array_map(static fn (array $u): array => [$u['id'], $u['username'], $u['role'], $u['is_active']], $users), JSON_THROW_ON_ERROR);
};

if (!$readonlyPlusOne && $isJson) {
    $users = $admin->get('/api/users.php')['data']['users'] ?? [];
    $beforeUsers = $userFingerprint($users);
    $beforeStats = $countsNow($admin->get('/api/backup.php')['data']);
    $staffId = (int)(sql_first_row_at($users, 'username', 'staff')['id'] ?? 0);
    $locked = [
        'users create' => $admin->send('POST', '/api/users.php', ['action' => 'create', 'username' => 'smoke_new', 'full_name' => 'Smoke New', 'password' => 'SmokeNew@2026', 'role' => 'staff']),
        'users toggle_active' => $admin->send('POST', '/api/users.php', ['action' => 'toggle_active', 'user_id' => $staffId]),
        'users update_role' => $admin->send('POST', '/api/users.php', ['action' => 'update_role', 'user_id' => $staffId, 'role' => 'viewer']),
        'users reset_password' => $admin->send('POST', '/api/users.php', ['action' => 'reset_password', 'user_id' => $staffId, 'password' => 'Changed@2026x']),
        'backup cleanup_sample_data' => $admin->send('POST', '/api/backup.php', ['action' => 'cleanup_sample_data', 'confirm_phrase' => 'CLEANUP', 'remove_demo_users' => true]),
        'backup JSON restore' => $admin->upload('/api/backup.php', [], 'backup_file', 'backup.json', $dlJson['body'], 'application/json'),
    ];
    foreach ($locked as $name => $res) {
        Check::that("demo lock: {$name} is refused (403, demo_locked)", $res['status'] === 403 && ($res['data']['demo_locked'] ?? false) === true && str_contains((string)($res['data']['error'] ?? ''), 'Disabled in the demo'), "status {$res['status']} " . substr($res['body'], 0, 160));
    }
    $afterUsers = $userFingerprint($admin->get('/api/users.php')['data']['users'] ?? []);
    $afterStats = $countsNow($admin->get('/api/backup.php')['data']);
    Check::that('demo lock: users unchanged after the six refused calls', $afterUsers === $beforeUsers);
    Check::that('demo lock: backup counts unchanged after the six refused calls', $afterStats === $beforeStats, "before={$beforeStats} after={$afterStats}");
    Check::that('demo lock: staff still signs in with the original password', login_as($base, STAFF_USER, STAFF_PASS)[1]['status'] === 200);
}

// ---------------------------------------------------------------------------
// 9. MySQL path: the lock is off, so every locked action must work (disposable database only)
// ---------------------------------------------------------------------------
if (!$readonlyPlusOne && !$isJson) {
    $throwaway = 'smoke' . bin2hex(random_bytes(3));
    $firstPass = 'SmokeFirst@2026';
    $created = $admin->send('POST', '/api/users.php', ['action' => 'create', 'username' => $throwaway, 'full_name' => 'Smoke Throwaway', 'password' => $firstPass, 'role' => 'staff']);
    Check::that('mysql: users create works', $created['status'] === 200 && ($created['data']['ok'] ?? false) === true, substr($created['body'], 0, 160));
    $row = sql_first_row_at($admin->get('/api/users.php')['data']['users'] ?? [], 'username', $throwaway);
    $uid = (int)($row['id'] ?? 0);
    Check::that('mysql: the new user is listed and active', $uid > 0 && (int)($row['is_active'] ?? 0) === 1);
    Check::that('mysql: the new user signs in as staff', login_as($base, $throwaway, $firstPass)[1]['status'] === 200);

    Check::that('mysql: toggle_active deactivates', $admin->send('POST', '/api/users.php', ['action' => 'toggle_active', 'user_id' => $uid])['status'] === 200);
    Check::that('mysql: a deactivated user cannot sign in (403)', login_as($base, $throwaway, $firstPass)[1]['status'] === 403);
    Check::that('mysql: toggle_active reactivates', $admin->send('POST', '/api/users.php', ['action' => 'toggle_active', 'user_id' => $uid])['status'] === 200);
    Check::that('mysql: update_role to viewer works', $admin->send('POST', '/api/users.php', ['action' => 'update_role', 'user_id' => $uid, 'role' => 'viewer'])['status'] === 200);
    [$demoted, $demotedLogin] = login_as($base, $throwaway, $firstPass);
    Check::that('mysql: a fresh sign-in shows the new role', ($demotedLogin['data']['user']['role'] ?? '') === 'viewer');
    Check::that('mysql: the demoted user cannot write (403)', $demoted->send('POST', '/api/records.php', ['barangay_id' => $firstBarangay, 'subcategory_id' => $subId, 'calendar_year' => MANUAL_YEAR])['status'] === 403);
    $secondPass = 'SmokeSecond@2026';
    Check::that('mysql: reset_password works', $admin->send('POST', '/api/users.php', ['action' => 'reset_password', 'user_id' => $uid, 'password' => $secondPass])['status'] === 200);
    Check::that('mysql: the old password no longer works (401)', login_as($base, $throwaway, $firstPass)[1]['status'] === 401);
    Check::that('mysql: the new password works', login_as($base, $throwaway, $secondPass)[1]['status'] === 200);
    Check::that('mysql: the admin cannot deactivate their own account (422)', $admin->send('POST', '/api/users.php', ['action' => 'toggle_active', 'user_id' => (int)($adminLogin['data']['user']['id'] ?? 0)])['status'] === 422);

    // Restore round trip: download, restore the same file, counts must not change.
    $dumpNow = json_decode($admin->get('/api/backup.php?action=download_json')['body'], true);
    $restoredTables = ['drrm_events', 'gad_records', 'drrm_records', 'internal_office_records'];
    $expectedRestored = 0;
    foreach ($restoredTables as $table) {
        $expectedRestored += count($dumpNow['tables'][$table] ?? []);
    }
    $statsBeforeRestore = $countsNow($admin->get('/api/backup.php')['data']);
    $restore = $admin->upload('/api/backup.php', [], 'backup_file', 'backup.json', (string)json_encode($dumpNow), 'application/json');
    Check::that('mysql: JSON restore returns restored_rows equal to the file total', $restore['status'] === 200 && ($restore['data']['restored_rows'] ?? -1) === $expectedRestored && $expectedRestored > 0, "status {$restore['status']} expected={$expectedRestored} " . substr($restore['body'], 0, 160));
    Check::that('mysql: restore leaves every table count unchanged', $countsNow($admin->get('/api/backup.php')['data']) === $statsBeforeRestore);
    Check::that('mysql: restore without a file is rejected (422)', $admin->upload('/api/backup.php', [], 'other', 'x.json', '{}', 'application/json')['status'] === 422);

    // Cleanup runs last: it empties the five data tables.
    $wrongPhrase = $admin->send('POST', '/api/backup.php', ['action' => 'cleanup_sample_data', 'confirm_phrase' => 'cleanup']);
    Check::that('mysql: cleanup with the wrong phrase is rejected (422)', $wrongPhrase['status'] === 422);
    $cleanup = $admin->send('POST', '/api/backup.php', ['action' => 'cleanup_sample_data', 'confirm_phrase' => 'CLEANUP']);
    Check::that('mysql: cleanup_sample_data works', $cleanup['status'] === 200 && ($cleanup['data']['ok'] ?? false) === true, substr($cleanup['body'], 0, 160));
    $afterStats = $admin->get('/api/backup.php')['data']['stats'] ?? [];
    $allZero = $afterStats !== [] && array_sum(array_map('intval', $afterStats)) === 0;
    Check::that('mysql: after cleanup the five data tables are empty', $allZero, stats_line($afterStats));
    $emptyDash = $admin->get('/api/dashboard.php');
    Check::that('mysql: the dashboard still loads when empty', ($emptyDash['data']['ok'] ?? false) === true);
    Check::that('mysql: reference data survives cleanup (40 barangays)', count($admin->get('/api/records.php?meta=1')['data']['barangays'] ?? []) === 40);
}

echo 'SMOKE driver=' . $driver . ' passed=' . Check::$passed . ' failed=' . Check::$failed . "\n";
exit(Check::$failed === 0 ? 0 : 1);

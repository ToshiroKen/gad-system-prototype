<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = get_db();

if ($method === 'GET') {
    require_login(true);

    $year = (int)($_GET['year'] ?? 2026);
    $period = clean_str($_GET['period'] ?? 'Annual', 40) ?: 'Annual';
    $sector = clean_str($_GET['sector'] ?? '', 80);
    $search = clean_str($_GET['q'] ?? '', 120);

    $where = ['1=1'];
    $params = [$year, $period];
    if ($sector !== '') {
        $where[] = 'd.sector = ?';
        $params[] = $sector;
    }
    if ($search !== '') {
        $where[] = '(d.dept_name LIKE ? OR d.short_code LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    $sql = '
        SELECT
            d.id AS department_id, d.dept_no, d.dept_name, d.short_code, d.sector,
            r.id AS record_id,
            COALESCE(r.perm_male, 0) AS perm_male,
            COALESCE(r.perm_female, 0) AS perm_female,
            COALESCE(r.perm_nb, 0) AS perm_nb,
            COALESCE(r.coterm_male, 0) AS coterm_male,
            COALESCE(r.coterm_female, 0) AS coterm_female,
            COALESCE(r.coterm_nb, 0) AS coterm_nb,
            COALESCE(r.elective_male, 0) AS elective_male,
            COALESCE(r.elective_female, 0) AS elective_female,
            COALESCE(r.elective_nb, 0) AS elective_nb,
            COALESCE(r.jo_male, 0) AS jo_male,
            COALESCE(r.jo_female, 0) AS jo_female,
            COALESCE(r.jo_nb, 0) AS jo_nb,
            COALESCE(r.cos_male, 0) AS cos_male,
            COALESCE(r.cos_female, 0) AS cos_female,
            COALESCE(r.cos_nb, 0) AS cos_nb,
            COALESCE(r.grand_male, 0) AS grand_male,
            COALESCE(r.grand_female, 0) AS grand_female,
            COALESCE(r.grand_nb, 0) AS grand_nb,
            COALESCE(r.grand_total, 0) AS grand_total,
            r.remarks,
            r.updated_at
        FROM departments d
        LEFT JOIN internal_office_records r
               ON r.department_id = d.id
              AND r.calendar_year = ?
              AND r.reporting_period = ?
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY d.dept_no ASC
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $totals = [
        'perm_male' => 0, 'perm_female' => 0, 'perm_nb' => 0,
        'coterm_male' => 0, 'coterm_female' => 0, 'coterm_nb' => 0,
        'elective_male' => 0, 'elective_female' => 0, 'elective_nb' => 0,
        'jo_male' => 0, 'jo_female' => 0, 'jo_nb' => 0,
        'cos_male' => 0, 'cos_female' => 0, 'cos_nb' => 0,
        'grand_male' => 0, 'grand_female' => 0, 'grand_nb' => 0, 'grand_total' => 0,
    ];
    foreach ($rows as $row) {
        foreach ($totals as $k => $_) {
            $totals[$k] += (int)$row[$k];
        }
    }

    $sectors = $pdo->query('SELECT DISTINCT sector FROM departments ORDER BY sector ASC')->fetchAll(PDO::FETCH_COLUMN);

    json_response([
        'ok' => true,
        'year' => $year,
        'period' => $period,
        'rows' => $rows,
        'totals' => $totals,
        'sectors' => $sectors,
    ]);
}

if ($method === 'POST') {
    $user = require_role(['admin', 'staff'], true);
    verify_csrf();
    $input = get_json_input();

    $deptId = (int)($input['department_id'] ?? 0);
    $year = (int)($input['calendar_year'] ?? 2026);
    $period = clean_str($input['reporting_period'] ?? 'Annual', 40) ?: 'Annual';
    $remarks = clean_str($input['remarks'] ?? '', 255);

    if ($deptId <= 0 || $year < 2000 || $year > 2100) {
        json_error('Valid Department and Calendar Year are required.', 422);
    }

    $fields = [
        'perm_male', 'perm_female', 'perm_nb',
        'coterm_male', 'coterm_female', 'coterm_nb',
        'elective_male', 'elective_female', 'elective_nb',
        'jo_male', 'jo_female', 'jo_nb',
        'cos_male', 'cos_female', 'cos_nb',
    ];

    $values = [];
    foreach ($fields as $f) {
        $v = parse_non_negative_int($input[$f] ?? 0);
        if ($v === null) {
            json_error("Field {$f} must be a non-negative whole number.", 422);
        }
        $values[$f] = $v;
    }

    $stmt = $pdo->prepare('
        INSERT INTO internal_office_records (
            department_id, calendar_year, reporting_period,
            perm_male, perm_female, perm_nb,
            coterm_male, coterm_female, coterm_nb,
            elective_male, elective_female, elective_nb,
            jo_male, jo_female, jo_nb,
            cos_male, cos_female, cos_nb,
            encoded_by, remarks
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            perm_male = VALUES(perm_male), perm_female = VALUES(perm_female), perm_nb = VALUES(perm_nb),
            coterm_male = VALUES(coterm_male), coterm_female = VALUES(coterm_female), coterm_nb = VALUES(coterm_nb),
            elective_male = VALUES(elective_male), elective_female = VALUES(elective_female), elective_nb = VALUES(elective_nb),
            jo_male = VALUES(jo_male), jo_female = VALUES(jo_female), jo_nb = VALUES(jo_nb),
            cos_male = VALUES(cos_male), cos_female = VALUES(cos_female), cos_nb = VALUES(cos_nb),
            encoded_by = VALUES(encoded_by), remarks = VALUES(remarks)
    ');

    $stmt->execute([
        $deptId, $year, $period,
        $values['perm_male'], $values['perm_female'], $values['perm_nb'],
        $values['coterm_male'], $values['coterm_female'], $values['coterm_nb'],
        $values['elective_male'], $values['elective_female'], $values['elective_nb'],
        $values['jo_male'], $values['jo_female'], $values['jo_nb'],
        $values['cos_male'], $values['cos_female'], $values['cos_nb'],
        $user['id'], $remarks,
    ]);

    log_audit('UPSERT_INTERNAL_OFFICE', 'internal_office', "Updated department_id={$deptId}, year={$year}", $user);
    json_response(['ok' => true, 'message' => 'Internal Office personnel complement saved.']);
}

json_error('Method not allowed.', 405);

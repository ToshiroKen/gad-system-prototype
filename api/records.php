<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = get_db();

if ($method === 'GET') {
    require_login(true);

    if (($_GET['meta'] ?? '') === '1') {
        $barangays = $pdo->query('SELECT id, brgy_no, brgy_name, label, district FROM barangays ORDER BY brgy_no ASC')->fetchAll();
        $categories = $pdo->query('SELECT id, code, name, sheet_name, source_office, priority_tier FROM gad_categories ORDER BY code ASC')->fetchAll();
        $subcategories = $pdo->query('SELECT id, category_id, group_header, name, sex_mode, sort_order FROM gad_subcategories ORDER BY category_id ASC, sort_order ASC')->fetchAll();
        json_response([
            'ok' => true,
            'barangays' => $barangays,
            'categories' => $categories,
            'subcategories' => $subcategories,
        ]);
    }

    $categoryCode = clean_str($_GET['category'] ?? '', 20);
    $subcategoryId = (int)($_GET['subcategory_id'] ?? 0);
    $barangayId = (int)($_GET['barangay_id'] ?? 0);
    $year = (int)($_GET['year'] ?? 0);
    $period = clean_str($_GET['period'] ?? '', 40);
    $search = clean_str($_GET['q'] ?? '', 120);
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(100, max(10, (int)($_GET['per_page'] ?? 25)));
    $offset = ($page - 1) * $perPage;

    $where = ['1=1'];
    $params = [];

    if ($categoryCode !== '') {
        $where[] = 'c.code = ?';
        $params[] = $categoryCode;
    }
    if ($subcategoryId > 0) {
        $where[] = 's.id = ?';
        $params[] = $subcategoryId;
    }
    if ($barangayId > 0) {
        $where[] = 'b.id = ?';
        $params[] = $barangayId;
    }
    if ($year > 0) {
        $where[] = 'r.calendar_year = ?';
        $params[] = $year;
    }
    if ($period !== '') {
        $where[] = 'r.reporting_period = ?';
        $params[] = $period;
    }
    if ($search !== '') {
        $where[] = '(b.label LIKE ? OR c.name LIKE ? OR s.name LIKE ? OR s.group_header LIKE ? OR r.remarks LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }

    $whereSql = implode(' AND ', $where);

    $countSql = "
        SELECT COUNT(*) AS cnt,
               COALESCE(SUM(r.male_count), 0) AS sum_male,
               COALESCE(SUM(r.female_count), 0) AS sum_female,
               COALESCE(SUM(r.non_binary_count), 0) AS sum_nb,
               COALESCE(SUM(r.total_count), 0) AS sum_total
        FROM gad_records r
        JOIN barangays b ON b.id = r.barangay_id
        JOIN gad_subcategories s ON s.id = r.subcategory_id
        JOIN gad_categories c ON c.id = s.category_id
        WHERE {$whereSql}
    ";
    $stmtCnt = $pdo->prepare($countSql);
    $stmtCnt->execute($params);
    $agg = $stmtCnt->fetch() ?: ['cnt' => 0, 'sum_male' => 0, 'sum_female' => 0, 'sum_nb' => 0, 'sum_total' => 0];
    $totalRows = (int)$agg['cnt'];

    $dataSql = "
        SELECT
            r.id, r.barangay_id, r.subcategory_id, r.calendar_year, r.reporting_period,
            r.male_count, r.female_count, r.non_binary_count, r.total_count, r.remarks, r.updated_at,
            b.brgy_no, b.label AS barangay_label, b.district,
            c.code AS category_code, c.name AS category_name,
            s.group_header, s.name AS subcategory_name, s.sex_mode,
            u.full_name AS encoded_by_name
        FROM gad_records r
        JOIN barangays b ON b.id = r.barangay_id
        JOIN gad_subcategories s ON s.id = r.subcategory_id
        JOIN gad_categories c ON c.id = s.category_id
        LEFT JOIN users u ON u.id = r.encoded_by
        WHERE {$whereSql}
        ORDER BY r.calendar_year DESC, c.code ASC, b.brgy_no ASC, s.sort_order ASC
        LIMIT {$perPage} OFFSET {$offset}
    ";
    $stmtData = $pdo->prepare($dataSql);
    $stmtData->execute($params);
    $rows = $stmtData->fetchAll();

    json_response([
        'ok' => true,
        'rows' => $rows,
        'summary' => [
            'total_records' => $totalRows,
            'male' => (int)$agg['sum_male'],
            'female' => (int)$agg['sum_female'],
            'non_binary' => (int)$agg['sum_nb'],
            'grand_total' => (int)$agg['sum_total'],
        ],
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total_rows' => $totalRows,
            'total_pages' => max(1, (int)ceil($totalRows / $perPage)),
        ],
    ]);
}

if ($method === 'POST') {
    $user = require_role(['admin', 'staff'], true);
    verify_csrf();
    $input = get_json_input();

    $barangayId = (int)($input['barangay_id'] ?? 0);
    $subcategoryId = (int)($input['subcategory_id'] ?? 0);
    $year = (int)($input['calendar_year'] ?? 2026);
    $period = clean_str($input['reporting_period'] ?? 'Annual', 40) ?: 'Annual';
    $male = parse_non_negative_int($input['male_count'] ?? 0);
    $female = parse_non_negative_int($input['female_count'] ?? 0);
    $nb = parse_non_negative_int($input['non_binary_count'] ?? 0);
    $remarks = clean_str($input['remarks'] ?? '', 255);

    if ($barangayId <= 0 || $subcategoryId <= 0 || $year < 2000 || $year > 2100) {
        json_error('Please select a valid Barangay, Sub-Category, and Calendar Year.', 422);
    }
    if ($male === null || $female === null || $nb === null) {
        json_error('Counts must be non-negative whole numbers.', 422);
    }

    // Check sex_mode constraint
    $subStmt = $pdo->prepare('SELECT name, sex_mode FROM gad_subcategories WHERE id = ?');
    $subStmt->execute([$subcategoryId]);
    $sub = $subStmt->fetch();
    if (!$sub) {
        json_error('Invalid sub-category selected.', 422);
    }
    if ($sub['sex_mode'] === 'female_only') {
        $male = 0;
        $nb = 0;
    }

    $upsert = $pdo->prepare('
        INSERT INTO gad_records (barangay_id, subcategory_id, calendar_year, reporting_period, male_count, female_count, non_binary_count, encoded_by, remarks)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            male_count = VALUES(male_count),
            female_count = VALUES(female_count),
            non_binary_count = VALUES(non_binary_count),
            encoded_by = VALUES(encoded_by),
            remarks = VALUES(remarks)
    ');
    $upsert->execute([$barangayId, $subcategoryId, $year, $period, $male, $female, $nb, $user['id'], $remarks]);

    log_audit('UPSERT_RECORD', 'repository', "Saved record for brgy_id={$barangayId}, subcat_id={$subcategoryId}, year={$year}", $user);
    json_response(['ok' => true, 'message' => 'GAD record saved successfully.']);
}

if ($method === 'DELETE') {
    $user = require_role(['admin', 'staff'], true);
    verify_csrf();
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_error('Valid record ID is required.', 422);
    }
    $stmt = $pdo->prepare('DELETE FROM gad_records WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        json_error('Record not found.', 404);
    }
    log_audit('DELETE_RECORD', 'repository', "Deleted gad_record id={$id}", $user);
    json_response(['ok' => true, 'message' => 'Record deleted.']);
}

json_error('Method not allowed.', 405);

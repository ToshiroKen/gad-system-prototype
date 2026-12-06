<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/template_registry.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = get_db();

if ($method === 'GET') {
    require_login(true);

    $events = $pdo->query('
        SELECT e.*,
               u.full_name AS created_by_name,
               COALESCE(SUM(CASE WHEN r.indicator_name = "Total Evacuees" THEN r.male_count ELSE 0 END), 0) AS evac_male,
               COALESCE(SUM(CASE WHEN r.indicator_name = "Total Evacuees" THEN r.female_count ELSE 0 END), 0) AS evac_female,
               COALESCE(SUM(CASE WHEN r.indicator_name = "Total Evacuees" THEN r.non_binary_count ELSE 0 END), 0) AS evac_nb,
               COALESCE(SUM(CASE WHEN r.indicator_name = "Total Evacuees" THEN r.total_count ELSE 0 END), 0) AS evac_total,
               COALESCE(SUM(CASE WHEN r.indicator_group = "RELIEF & RECOVERY (BY HH HEAD SEX)" THEN r.total_count ELSE 0 END), 0) AS relief_total,
               COUNT(DISTINCT r.barangay_id) AS affected_barangays
        FROM drrm_events e
        LEFT JOIN users u ON u.id = e.created_by
        LEFT JOIN drrm_records r ON r.event_id = e.id
        GROUP BY e.id
        ORDER BY e.disaster_date DESC, e.id DESC
    ')->fetchAll();

    $eventId = (int)($_GET['event_id'] ?? 0);
    if ($eventId <= 0 && !empty($events)) {
        $eventId = (int)$events[0]['id'];
    }

    $selectedEvent = null;
    $records = [];
    $indicatorTotals = [];
    $barangaySummary = [];
    $barangays = $pdo->query('SELECT id, brgy_no, label, district FROM barangays ORDER BY brgy_no ASC')->fetchAll();

    if ($eventId > 0) {
        foreach ($events as $ev) {
            if ((int)$ev['id'] === $eventId) {
                $selectedEvent = $ev;
                break;
            }
        }
        $brgyFilter = (int)($_GET['barangay_id'] ?? 0);
        $q = clean_str($_GET['q'] ?? '', 100);

        $where = ['r.event_id = ?'];
        $params = [$eventId];
        if ($brgyFilter > 0) {
            $where[] = 'r.barangay_id = ?';
            $params[] = $brgyFilter;
        }
        if ($q !== '') {
            $where[] = '(b.label LIKE ? OR r.indicator_name LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        $sql = '
            SELECT r.*, b.brgy_no, b.label AS barangay_label, b.district
            FROM drrm_records r
            JOIN barangays b ON b.id = r.barangay_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY b.brgy_no ASC, r.indicator_group ASC, r.id ASC
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $records = $stmt->fetchAll();

        $stmtInd = $pdo->prepare('
            SELECT indicator_group, indicator_name,
                   COALESCE(SUM(male_count), 0) AS male_count,
                   COALESCE(SUM(female_count), 0) AS female_count,
                   COALESCE(SUM(non_binary_count), 0) AS non_binary_count,
                   COALESCE(SUM(total_count), 0) AS total_count
            FROM drrm_records
            WHERE event_id = ?
            GROUP BY indicator_group, indicator_name
            ORDER BY indicator_group ASC, indicator_name ASC
        ');
        $stmtInd->execute([$eventId]);
        $indicatorTotals = $stmtInd->fetchAll();

        // Pivot per barangay for clean matrix view
        $stmtBrgy = $pdo->prepare('
            SELECT b.id AS barangay_id, b.brgy_no, b.label AS barangay_label, b.district,
                   r.indicator_name, r.male_count, r.female_count, r.non_binary_count, r.total_count
            FROM barangays b
            LEFT JOIN drrm_records r ON r.barangay_id = b.id AND r.event_id = ?
            ORDER BY b.brgy_no ASC
        ');
        $stmtBrgy->execute([$eventId]);
        $matrix = [];
        foreach ($stmtBrgy->fetchAll() as $row) {
            $bid = (int)$row['barangay_id'];
            if (!isset($matrix[$bid])) {
                $matrix[$bid] = [
                    'barangay_id' => $bid,
                    'brgy_no' => (int)$row['brgy_no'],
                    'barangay_label' => $row['barangay_label'],
                    'district' => $row['district'],
                    'indicators' => [],
                ];
            }
            if ($row['indicator_name']) {
                $matrix[$bid]['indicators'][$row['indicator_name']] = [
                    'male' => (int)$row['male_count'],
                    'female' => (int)$row['female_count'],
                    'nb' => (int)$row['non_binary_count'],
                    'total' => (int)$row['total_count'],
                ];
            }
        }
        $barangaySummary = array_values($matrix);
    }

    json_response([
        'ok' => true,
        'events' => $events,
        'selected_event' => $selectedEvent,
        'indicators' => get_drrm_indicators(),
        'indicator_totals' => $indicatorTotals,
        'records' => $records,
        'barangay_matrix' => $barangaySummary,
        'barangays' => $barangays,
    ]);
}

if ($method === 'POST') {
    $user = require_role(['admin', 'staff'], true);
    verify_csrf();
    $input = get_json_input();
    $action = $input['action'] ?? 'save_record';

    if ($action === 'save_event') {
        $id = (int)($input['id'] ?? 0);
        $name = clean_str($input['disaster_name'] ?? '', 180);
        $type = clean_str($input['disaster_type'] ?? '', 80);
        $date = clean_str($input['disaster_date'] ?? '', 20);
        $alert = clean_str($input['alert_level'] ?? '', 60);
        $status = clean_str($input['status'] ?? 'Active Monitoring', 40);
        $remarks = clean_str($input['remarks'] ?? '', 500);

        $allowedStatus = ['Active Monitoring', 'Response', 'Recovery', 'Closed'];
        if (!in_array($status, $allowedStatus, true)) {
            $status = 'Active Monitoring';
        }
        if ($name === '' || $type === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            json_error('Disaster Name, Type, and valid Date (YYYY-MM-DD) are required.', 422);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE drrm_events SET disaster_name=?, disaster_type=?, disaster_date=?, alert_level=?, status=?, remarks=? WHERE id=?');
            $stmt->execute([$name, $type, $date, $alert, $status, $remarks, $id]);
            log_audit('UPDATE_DRRM_EVENT', 'drrm', "Updated DRRM event id={$id} ({$name})", $user);
        } else {
            $stmt = $pdo->prepare('INSERT INTO drrm_events (disaster_name, disaster_type, disaster_date, alert_level, status, remarks, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $type, $date, $alert, $status, $remarks, $user['id']]);
            $id = (int)$pdo->lastInsertId();
            log_audit('CREATE_DRRM_EVENT', 'drrm', "Created DRRM event id={$id} ({$name})", $user);
        }
        json_response(['ok' => true, 'event_id' => $id, 'message' => 'DRRM disaster event saved.']);
    }

    if ($action === 'save_record') {
        $eventId = (int)($input['event_id'] ?? 0);
        $barangayId = (int)($input['barangay_id'] ?? 0);
        $indicatorName = clean_str($input['indicator_name'] ?? '', 150);
        $male = parse_non_negative_int($input['male_count'] ?? 0);
        $female = parse_non_negative_int($input['female_count'] ?? 0);
        $nb = parse_non_negative_int($input['non_binary_count'] ?? 0);

        $validInd = null;
        foreach (get_drrm_indicators() as $ind) {
            if ($ind['name'] === $indicatorName) {
                $validInd = $ind;
                break;
            }
        }
        if ($eventId <= 0 || $barangayId <= 0 || !$validInd) {
            json_error('Valid Disaster Event, Barangay, and DRRM Indicator are required.', 422);
        }
        if ($male === null || $female === null || $nb === null) {
            json_error('Counts must be non-negative whole numbers.', 422);
        }

        $stmt = $pdo->prepare('
            INSERT INTO drrm_records (event_id, barangay_id, indicator_group, indicator_name, male_count, female_count, non_binary_count, encoded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                indicator_group = VALUES(indicator_group),
                male_count = VALUES(male_count),
                female_count = VALUES(female_count),
                non_binary_count = VALUES(non_binary_count),
                encoded_by = VALUES(encoded_by)
        ');
        $stmt->execute([$eventId, $barangayId, $validInd['group'], $validInd['name'], $male, $female, $nb, $user['id']]);
        log_audit('UPSERT_DRRM_RECORD', 'drrm', "Saved DRRM record event={$eventId}, brgy={$barangayId}, ind={$indicatorName}", $user);
        json_response(['ok' => true, 'message' => 'DRRM barangay record updated.']);
    }

    if ($action === 'save_barangay_batch') {
        $eventId = (int)($input['event_id'] ?? 0);
        $barangayId = (int)($input['barangay_id'] ?? 0);
        $items = $input['items'] ?? [];
        if ($eventId <= 0 || $barangayId <= 0 || !is_array($items)) {
            json_error('Valid event, barangay, and indicator counts are required.', 422);
        }
        $indMap = [];
        foreach (get_drrm_indicators() as $ind) {
            $indMap[$ind['name']] = $ind['group'];
        }
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO drrm_records (event_id, barangay_id, indicator_group, indicator_name, male_count, female_count, non_binary_count, encoded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    indicator_group = VALUES(indicator_group),
                    male_count = VALUES(male_count),
                    female_count = VALUES(female_count),
                    non_binary_count = VALUES(non_binary_count),
                    encoded_by = VALUES(encoded_by)
            ');
            foreach ($items as $indName => $vals) {
                if (!isset($indMap[$indName])) {
                    continue;
                }
                $m = parse_non_negative_int($vals['male'] ?? 0);
                $f = parse_non_negative_int($vals['female'] ?? 0);
                $n = parse_non_negative_int($vals['nb'] ?? 0);
                if ($m === null || $f === null || $n === null) {
                    throw new InvalidArgumentException("Invalid count for {$indName}");
                }
                $stmt->execute([$eventId, $barangayId, $indMap[$indName], $indName, $m, $f, $n, $user['id']]);
            }
            $pdo->commit();
            log_audit('UPSERT_DRRM_BATCH', 'drrm', "Updated all DRRM indicators for event={$eventId}, brgy={$barangayId}", $user);
            json_response(['ok' => true, 'message' => 'Barangay DRRM SADD indicators saved.']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_error($e->getMessage(), 422);
        }
    }

    json_error('Unsupported DRRM action.', 400);
}

if ($method === 'DELETE') {
    $user = require_role(['admin', 'staff'], true);
    verify_csrf();
    $eventId = (int)($_GET['event_id'] ?? 0);
    if ($eventId <= 0) {
        json_error('Valid event_id is required.', 422);
    }
    $stmt = $pdo->prepare('DELETE FROM drrm_events WHERE id = ?');
    $stmt->execute([$eventId]);
    log_audit('DELETE_DRRM_EVENT', 'drrm', "Deleted DRRM event id={$eventId}", $user);
    json_response(['ok' => true, 'message' => 'DRRM event deleted.']);
}

json_error('Method not allowed.', 405);

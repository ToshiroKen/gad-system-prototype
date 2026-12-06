<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/xlsx_reader.php';
require_once __DIR__ . '/../includes/xlsx_writer.php';
require_once __DIR__ . '/../includes/template_registry.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = get_db();

if ($method === 'GET') {
    require_login(true);
    $action = $_GET['action'] ?? 'list';

    if ($action === 'download_template') {
        $code = clean_str($_GET['code'] ?? '06', 20);
        $specs = get_template_specs();
        if (!isset($specs[$code])) {
            json_error('Unknown template code.', 404);
        }
        $spec = $specs[$code];
        $sheets = [];

        if ($code === '01.1') {
            $depts = $pdo->query('SELECT dept_no, dept_name FROM departments ORDER BY dept_no ASC')->fetchAll();
            $r1 = ['PERSONNEL COMPLEMENT — City Government of Legazpi'];
            $r2 = ['No.', 'Department / Office', 'Permanent Employees', '', '', '', 'Co-Terminous', '', '', '', 'Elective', '', '', '', 'Job Order Employees', '', '', '', 'Contract of Service Workers', '', '', '', 'GRAND TOTAL', '', '', ''];
            $r3 = ['', ''];
            for ($i = 0; $i < 6; $i++) {
                array_push($r3, 'Male', 'Female', 'Non-Binary', 'Total');
            }
            $rows = [$r1, $r2, $r3];
            foreach ($depts as $d) {
                $row = [(int)$d['dept_no'], $d['dept_name']];
                for ($i = 0; $i < 24; $i++) {
                    $row[] = 0;
                }
                $rows[] = $row;
            }
            $sheets[] = ['name' => $spec['sheet_name'], 'header_rows' => 3, 'rows' => $rows];
            $filename = 'Template_01.1_Internal_Office_Personnel.xlsx';
        } elseif ($code === '10') {
            $brgys = $pdo->query('SELECT label FROM barangays ORDER BY brgy_no ASC')->fetchAll(PDO::FETCH_COLUMN);
            $inds = get_drrm_indicators();
            $r1 = ['CITY OF LEGAZPI - GENDER AND DEVELOPMENT (GAD) DATABASE'];
            $r2 = ['Disaster Risk Reduction and Management (DRRM) | SADD Evacuation and Relief Data by Barangay'];
            $r3 = ['Name of Disaster:', 'Sample Disaster Event', '', '', '', '', '', '', 'Date of Disaster:', date('Y-m-d'), '', '', '', '', '', '', '', 'Type of Disaster:', 'Typhoon / Flood'];
            $r4 = [''];
            $r5 = ['BrgyNo. - BrgyName'];
            $r6 = [''];
            $r7 = [''];
            foreach ($inds as $ind) {
                $r5[] = $ind['group'];
                $r5[] = ''; $r5[] = ''; $r5[] = '';
                $r6[] = $ind['name'];
                $r6[] = ''; $r6[] = ''; $r6[] = '';
                if ($ind['sex_mode'] === 'hh_head') {
                    array_push($r7, 'Male Head', 'Female Head', 'NB Head', 'Total');
                } else {
                    array_push($r7, 'Male', 'Female', 'Non-Binary', 'Total');
                }
            }
            $rows = [$r1, $r2, $r3, $r4, $r5, $r6, $r7];
            foreach ($brgys as $label) {
                $row = [$label];
                for ($i = 0; $i < count($inds) * 4; $i++) {
                    $row[] = 0;
                }
                $rows[] = $row;
            }
            $sheets[] = ['name' => $spec['sheet_name'], 'header_rows' => 7, 'rows' => $rows];
            $filename = 'Template_10_DRRM_Disaster.xlsx';
        } else {
            $stmtCat = $pdo->prepare('SELECT id, name FROM gad_categories WHERE code = ?');
            $stmtCat->execute([$code]);
            $cat = $stmtCat->fetch();
            if (!$cat) {
                json_error('Category not found.', 404);
            }
            $stmtSub = $pdo->prepare('SELECT group_header, name, sex_mode FROM gad_subcategories WHERE category_id = ? ORDER BY sort_order ASC');
            $stmtSub->execute([$cat['id']]);
            $subs = $stmtSub->fetchAll();
            $brgys = $pdo->query('SELECT label FROM barangays ORDER BY brgy_no ASC')->fetchAll(PDO::FETCH_COLUMN);

            $r1 = ['CITY OF LEGAZPI - GENDER AND DEVELOPMENT (GAD) DATABASE'];
            $r2 = [$cat['name'] . ' | Standardized Barangay-Disaggregated Template'];
            $r3 = ['Calendar Year: 2026 | Standard Barangay-Disaggregated Template'];
            $r4 = [''];
            $r5 = ['BrgyNo. - BrgyName'];
            $r6 = [''];
            $r7 = [''];
            $colCount = 0;

            foreach ($subs as $sub) {
                if ($sub['sex_mode'] === 'female_only') {
                    $r5[] = $sub['group_header'];
                    $r6[] = $sub['name'];
                    $r7[] = 'Female';
                    $colCount += 1;
                } elseif ($sub['sex_mode'] === 'hh_head') {
                    array_push($r5, $sub['group_header'], '', '', '');
                    array_push($r6, $sub['name'], '', '', '');
                    array_push($r7, 'Male Head', 'Female Head', 'NB Head', 'Total');
                    $colCount += 4;
                } else {
                    array_push($r5, $sub['group_header'], '', '', '');
                    array_push($r6, $sub['name'], '', '', '');
                    array_push($r7, 'Male', 'Female', 'Non-Binary', 'Total');
                    $colCount += 4;
                }
            }
            $rows = [$r1, $r2, $r3, $r4, $r5, $r6, $r7];
            foreach ($brgys as $label) {
                $row = [$label];
                for ($i = 0; $i < $colCount; $i++) {
                    $row[] = 0;
                }
                $rows[] = $row;
            }
            $sheets[] = ['name' => $spec['sheet_name'], 'header_rows' => 7, 'rows' => $rows];
            $filename = 'Template_' . $code . '_' . preg_replace('/[^A-Za-z0-9]+/', '_', $spec['sheet_name']) . '.xlsx';
        }

        $bin = generate_xlsx_binary($sheets);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($bin));
        echo $bin;
        exit;
    }

    $batches = $pdo->query('
        SELECT b.*, u.full_name AS uploader_name
        FROM upload_batches b
        LEFT JOIN users u ON u.id = b.uploaded_by
        ORDER BY b.created_at DESC
        LIMIT 25
    ')->fetchAll();

    json_response([
        'ok' => true,
        'templates' => array_values(get_template_specs()),
        'batches' => $batches,
    ]);
}

if ($method === 'POST') {
    $user = require_role(['admin', 'staff'], true);
    verify_csrf();

    $templateCode = clean_str($_POST['template_code'] ?? '', 20);
    $calendarYear = (int)($_POST['calendar_year'] ?? 2026);
    $reportingPeriod = clean_str($_POST['reporting_period'] ?? 'Annual', 40) ?: 'Annual';
    $mode = ($_POST['mode'] ?? 'validate') === 'commit' ? 'commit' : 'validate';

    $specs = get_template_specs();
    if (!isset($specs[$templateCode])) {
        json_error('Please select a valid target template.', 422);
    }
    if ($calendarYear < 2000 || $calendarYear > 2100) {
        json_error('Calendar year must be between 2000 and 2100.', 422);
    }
    if (empty($_FILES['file']) || ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_error('Please choose a valid .xlsx or .csv file to upload.', 422);
    }
    if ((int)$_FILES['file']['size'] > MAX_UPLOAD_BYTES) {
        json_error('File exceeds the 10 MB maximum upload limit.', 422);
    }

    $origName = basename((string)$_FILES['file']['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['xlsx', 'csv'], true)) {
        json_error('Only .xlsx and .csv files are supported.', 422);
    }

    $tmpPath = $_FILES['file']['tmp_name'];
    $spec = $specs[$templateCode];

    try {
        if ($ext === 'xlsx') {
            $allSheets = read_xlsx_sheets($tmpPath);
            if (empty($allSheets)) {
                json_error('The uploaded workbook contains no readable sheets.', 422);
            }
            // Match target sheet by exact name or prefix, else first sheet
            $targetSheet = null;
            foreach ($allSheets as $sName => $sRows) {
                if (strcasecmp($sName, $spec['sheet_name']) === 0 || str_contains(strtolower($sName), strtolower($spec['sheet_name']))) {
                    $targetSheet = $sRows;
                    break;
                }
            }
            if ($targetSheet === null) {
                $targetSheet = reset($allSheets);
            }
        } else {
            $targetSheet = read_csv_sheet($tmpPath);
        }
    } catch (Throwable $e) {
        json_error('Failed to read spreadsheet: ' . $e->getMessage(), 422);
    }

    $errors = [];
    $parsedRecords = [];
    $previewRows = [];
    $rowsRead = 0;

    // ------------------------------------------------------------------------
    // PARSE & VALIDATE BY MODULE TYPE
    // ------------------------------------------------------------------------
    if ($templateCode === '01.1') {
        // Internal Office Personnel Complement by Department
        $depts = $pdo->query('SELECT id, dept_no, dept_name FROM departments')->fetchAll();
        $deptByNo = [];
        $deptByName = [];
        foreach ($depts as $d) {
            $deptByNo[(int)$d['dept_no']] = (int)$d['id'];
            $deptByName[normalize_label($d['dept_name'])] = ['id' => (int)$d['id'], 'name' => $d['dept_name']];
        }

        // Validate header row 2 contains Permanent Employees
        $r2Text = implode(' ', array_map('strval', $targetSheet[2] ?? []));
        if (!str_contains(strtolower($r2Text), 'permanent')) {
            $errors[] = ['row' => 2, 'column' => 'Headers', 'message' => 'Row 2 does not match Internal Office Personnel Complement template headers.'];
        }

        ksort($targetSheet);
        foreach ($targetSheet as $rIdx => $cells) {
            if ($rIdx < 4) {
                continue;
            }
            $colA = trim((string)($cells[1] ?? ''));
            $colB = trim((string)($cells[2] ?? ''));
            if ($colA === '' && $colB === '') {
                continue;
            }
            if (str_starts_with(strtoupper($colA), 'TOTAL') || str_starts_with(strtoupper($colB), 'TOTAL')) {
                continue;
            }
            $rowsRead++;

            $deptId = null;
            if (ctype_digit($colA) && isset($deptByNo[(int)$colA])) {
                $deptId = $deptByNo[(int)$colA];
            } elseif ($colB !== '' && isset($deptByName[normalize_label($colB)])) {
                $deptId = $deptByName[normalize_label($colB)]['id'];
            }

            if ($deptId === null) {
                $errors[] = ['row' => $rIdx, 'column' => 'A/B', 'message' => "Unrecognized department: '{$colA} - {$colB}'."];
                continue;
            }

            // Columns: Perm(3,4,5), Coterm(7,8,9), Elective(11,12,13), JO(15,16,17), COS(19,20,21)
            $colMap = [
                'perm_male' => 3, 'perm_female' => 4, 'perm_nb' => 5,
                'coterm_male' => 7, 'coterm_female' => 8, 'coterm_nb' => 9,
                'elective_male' => 11, 'elective_female' => 12, 'elective_nb' => 13,
                'jo_male' => 15, 'jo_female' => 16, 'jo_nb' => 17,
                'cos_male' => 19, 'cos_female' => 20, 'cos_nb' => 21,
            ];
            $rowPayload = ['department_id' => $deptId, 'dept_name' => $colB ?: "Dept #{$colA}"];
            $rowBad = false;
            foreach ($colMap as $field => $cIdx) {
                $parsed = parse_non_negative_int($cells[$cIdx] ?? 0);
                if ($parsed === null) {
                    $errors[] = ['row' => $rIdx, 'column' => xlsx_index_to_col($cIdx), 'message' => "Invalid non-negative integer for {$field}: '" . ($cells[$cIdx] ?? '') . "'"];
                    $rowBad = true;
                } else {
                    $rowPayload[$field] = $parsed;
                }
            }
            if (!$rowBad) {
                $parsedRecords[] = $rowPayload;
                if (count($previewRows) < 8) {
                    $previewRows[] = [
                        'label' => $rowPayload['dept_name'],
                        'male' => $rowPayload['perm_male'] + $rowPayload['coterm_male'] + $rowPayload['elective_male'] + $rowPayload['jo_male'] + $rowPayload['cos_male'],
                        'female' => $rowPayload['perm_female'] + $rowPayload['coterm_female'] + $rowPayload['elective_female'] + $rowPayload['jo_female'] + $rowPayload['cos_female'],
                        'nb' => $rowPayload['perm_nb'] + $rowPayload['coterm_nb'] + $rowPayload['elective_nb'] + $rowPayload['jo_nb'] + $rowPayload['cos_nb'],
                    ];
                }
            }
        }
    } else {
        // Barangay-Disaggregated Templates (01A, 01B, 02..09, 10 DRRM)
        $brgys = $pdo->query('SELECT id, brgy_no, brgy_name, label FROM barangays')->fetchAll();
        $brgyByNo = [];
        $brgyByLabel = [];
        foreach ($brgys as $b) {
            $brgyByNo[(int)$b['brgy_no']] = (int)$b['id'];
            $brgyByLabel[normalize_label($b['label'])] = (int)$b['id'];
            $brgyByLabel[normalize_label($b['brgy_name'])] = (int)$b['id'];
        }

        // Build column mapping from Row 6 (sub-category) & Row 7 (sex header)
        $row6 = $targetSheet[6] ?? [];
        $row7 = $targetSheet[7] ?? [];
        if (empty($row6) || empty($row7)) {
            $errors[] = ['row' => 6, 'column' => 'Headers', 'message' => 'Missing template sub-category headers in Row 6 or sex headers in Row 7.'];
        }

        $expectedSubs = [];
        if ($templateCode === '10') {
            foreach (get_drrm_indicators() as $ind) {
                $expectedSubs[normalize_label($ind['name'])] = $ind;
            }
        } else {
            $stmtSub = $pdo->prepare('
                SELECT s.id, s.group_header, s.name, s.sex_mode
                FROM gad_subcategories s
                JOIN gad_categories c ON c.id = s.category_id
                WHERE c.code = ?
                ORDER BY s.sort_order ASC
            ');
            $stmtSub->execute([$templateCode]);
            foreach ($stmtSub->fetchAll() as $sub) {
                $expectedSubs[normalize_label($sub['name'])] = $sub;
            }
        }

        // Scan Row 6 columns starting at Col 2
        $colBlocks = [];
        $maxCol = max(!empty($row6) ? max(array_keys($row6)) : 1, !empty($row7) ? max(array_keys($row7)) : 1);
        $c = 2;
        while ($c <= $maxCol) {
            $subNameRaw = trim((string)($row6[$c] ?? ''));
            if ($subNameRaw === '') {
                $c++;
                continue;
            }
            $normSub = normalize_label($subNameRaw);
            if (!isset($expectedSubs[$normSub])) {
                $errors[] = ['row' => 6, 'column' => xlsx_index_to_col($c), 'message' => "Unrecognized sub-category '{$subNameRaw}' for template {$templateCode}."];
                $c++;
                continue;
            }
            $meta = $expectedSubs[$normSub];
            if (($meta['sex_mode'] ?? 'mfn') === 'female_only') {
                $colBlocks[] = [
                    'meta' => $meta,
                    'male_col' => null,
                    'female_col' => $c,
                    'nb_col' => null,
                ];
                $c += 1;
            } else {
                $colBlocks[] = [
                    'meta' => $meta,
                    'male_col' => $c,
                    'female_col' => $c + 1,
                    'nb_col' => $c + 2,
                ];
                $c += 4; // Male, Female, NB, Total
            }
        }

        if (empty($colBlocks)) {
            $errors[] = ['row' => 6, 'column' => 'B+', 'message' => 'No matching sub-category columns found for template ' . $templateCode . '.'];
        }

        // For DRRM, read Row 3 disaster metadata if present
        $disasterName = clean_str($_POST['disaster_name'] ?? '', 180);
        $disasterDate = clean_str($_POST['disaster_date'] ?? '', 20);
        $disasterType = clean_str($_POST['disaster_type'] ?? '', 80);
        if ($templateCode === '10') {
            $r3 = $targetSheet[3] ?? [];
            if ($disasterName === '' && !empty($r3[2])) $disasterName = clean_str((string)$r3[2], 180);
            if ($disasterDate === '' && !empty($r3[10])) $disasterDate = clean_str((string)$r3[10], 20);
            if ($disasterType === '' && !empty($r3[19])) $disasterType = clean_str((string)$r3[19], 80);
            if ($disasterName === '') $disasterName = pathinfo($origName, PATHINFO_FILENAME);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $disasterDate)) $disasterDate = date('Y-m-d');
            if ($disasterType === '') $disasterType = 'Typhoon / Flood';
        }

        ksort($targetSheet);
        foreach ($targetSheet as $rIdx => $cells) {
            if ($rIdx < 8) {
                continue;
            }
            $brgyRaw = trim((string)($cells[1] ?? ''));
            if ($brgyRaw === '') {
                continue;
            }
            if (str_starts_with(strtoupper($brgyRaw), 'TOTAL')) {
                continue;
            }
            $rowsRead++;

            // Resolve barangay ID
            $brgyId = null;
            $normBrgy = normalize_label($brgyRaw);
            if (isset($brgyByLabel[$normBrgy])) {
                $brgyId = $brgyByLabel[$normBrgy];
            } elseif (preg_match('/^(\d+)\s*[-–]/', $brgyRaw, $m) && isset($brgyByNo[(int)$m[1]])) {
                $brgyId = $brgyByNo[(int)$m[1]];
            }

            if ($brgyId === null) {
                $errors[] = ['row' => $rIdx, 'column' => 'A', 'message' => "Unknown Legazpi Barangay: '{$brgyRaw}'."];
                continue;
            }

            $rowMaleSum = 0;
            $rowFemaleSum = 0;
            $rowNbSum = 0;
            foreach ($colBlocks as $blk) {
                $m = $blk['male_col'] !== null ? parse_non_negative_int($cells[$blk['male_col']] ?? 0) : 0;
                $f = parse_non_negative_int($cells[$blk['female_col']] ?? 0);
                $n = $blk['nb_col'] !== null ? parse_non_negative_int($cells[$blk['nb_col']] ?? 0) : 0;

                if ($m === null) {
                    $errors[] = ['row' => $rIdx, 'column' => xlsx_index_to_col($blk['male_col']), 'message' => "Invalid integer in '{$blk['meta']['name']}' (Male)."];
                    continue;
                }
                if ($f === null) {
                    $errors[] = ['row' => $rIdx, 'column' => xlsx_index_to_col($blk['female_col']), 'message' => "Invalid integer in '{$blk['meta']['name']}' (Female)."];
                    continue;
                }
                if ($n === null) {
                    $errors[] = ['row' => $rIdx, 'column' => xlsx_index_to_col($blk['nb_col']), 'message' => "Invalid integer in '{$blk['meta']['name']}' (Non-Binary)."];
                    continue;
                }

                $parsedRecords[] = [
                    'barangay_id' => $brgyId,
                    'meta' => $blk['meta'],
                    'male' => $m,
                    'female' => $f,
                    'nb' => $n,
                ];
                $rowMaleSum += $m;
                $rowFemaleSum += $f;
                $rowNbSum += $n;
            }

            if (count($previewRows) < 8) {
                $previewRows[] = [
                    'label' => $brgyRaw,
                    'male' => $rowMaleSum,
                    'female' => $rowFemaleSum,
                    'nb' => $rowNbSum,
                ];
            }
        }
    }

    $errorCount = count($errors);
    if ($mode === 'validate') {
        json_response([
            'ok' => true,
            'mode' => 'validate',
            'file_name' => $origName,
            'template_code' => $templateCode,
            'rows_read' => $rowsRead,
            'parsed_entries' => count($parsedRecords),
            'error_count' => $errorCount,
            'errors' => array_slice($errors, 0, 50),
            'preview' => $previewRows,
            'ready_to_commit' => ($errorCount === 0 && count($parsedRecords) > 0),
        ]);
    }

    // COMMIT MODE: Strict validation gate (Risk R2 mitigation)
    if ($errorCount > 0 || empty($parsedRecords)) {
        $batchStmt = $pdo->prepare('
            INSERT INTO upload_batches (module, category_code, file_name, calendar_year, reporting_period, total_rows_read, valid_rows_imported, error_count, status, uploaded_by, notes)
            VALUES (?, ?, ?, ?, ?, ?, 0, ?, "rejected", ?, ?)
        ');
        $batchStmt->execute([$spec['module'], $templateCode, $origName, $calendarYear, $reportingPeriod, $rowsRead, max(1, $errorCount), $user['id'], 'Rejected due to validation errors']);
        log_audit('UPLOAD_REJECTED', 'upload', "Rejected {$origName} ({$templateCode}) with {$errorCount} validation error(s)", $user);

        json_response([
            'ok' => false,
            'error' => 'Upload rejected because validation failed. Fix the listed rows and re-upload.',
            'error_count' => $errorCount,
            'errors' => array_slice($errors, 0, 50),
        ], 422);
    }

    $pdo->beginTransaction();
    try {
        $batchStmt = $pdo->prepare('
            INSERT INTO upload_batches (module, category_code, file_name, calendar_year, reporting_period, total_rows_read, valid_rows_imported, error_count, status, uploaded_by, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, "imported", ?, ?)
        ');
        $batchStmt->execute([$spec['module'], $templateCode, $origName, $calendarYear, $reportingPeriod, $rowsRead, count($parsedRecords), $user['id'], 'Validated & committed via standardized uploader']);
        $batchId = (int)$pdo->lastInsertId();

        if ($templateCode === '01.1') {
            $stmtIO = $pdo->prepare('
                INSERT INTO internal_office_records (
                    department_id, calendar_year, reporting_period,
                    perm_male, perm_female, perm_nb,
                    coterm_male, coterm_female, coterm_nb,
                    elective_male, elective_female, elective_nb,
                    jo_male, jo_female, jo_nb,
                    cos_male, cos_female, cos_nb,
                    batch_id, encoded_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    perm_male = VALUES(perm_male), perm_female = VALUES(perm_female), perm_nb = VALUES(perm_nb),
                    coterm_male = VALUES(coterm_male), coterm_female = VALUES(coterm_female), coterm_nb = VALUES(coterm_nb),
                    elective_male = VALUES(elective_male), elective_female = VALUES(elective_female), elective_nb = VALUES(elective_nb),
                    jo_male = VALUES(jo_male), jo_female = VALUES(jo_female), jo_nb = VALUES(jo_nb),
                    cos_male = VALUES(cos_male), cos_female = VALUES(cos_female), cos_nb = VALUES(cos_nb),
                    batch_id = VALUES(batch_id), encoded_by = VALUES(encoded_by)
            ');
            foreach ($parsedRecords as $rec) {
                $stmtIO->execute([
                    $rec['department_id'], $calendarYear, $reportingPeriod,
                    $rec['perm_male'], $rec['perm_female'], $rec['perm_nb'],
                    $rec['coterm_male'], $rec['coterm_female'], $rec['coterm_nb'],
                    $rec['elective_male'], $rec['elective_female'], $rec['elective_nb'],
                    $rec['jo_male'], $rec['jo_female'], $rec['jo_nb'],
                    $rec['cos_male'], $rec['cos_female'], $rec['cos_nb'],
                    $batchId, $user['id'],
                ]);
            }
        } elseif ($templateCode === '10') {
            $evStmt = $pdo->prepare('INSERT INTO drrm_events (disaster_name, disaster_type, disaster_date, alert_level, status, remarks, created_by) VALUES (?, ?, ?, ?, "Response", ?, ?)');
            $evStmt->execute([$disasterName, $disasterType, $disasterDate, clean_str($_POST['alert_level'] ?? 'Imported Batch', 60), "Imported from {$origName}", $user['id']]);
            $eventId = (int)$pdo->lastInsertId();

            $drrmStmt = $pdo->prepare('
                INSERT INTO drrm_records (event_id, barangay_id, indicator_group, indicator_name, male_count, female_count, non_binary_count, batch_id, encoded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    male_count = VALUES(male_count),
                    female_count = VALUES(female_count),
                    non_binary_count = VALUES(non_binary_count),
                    batch_id = VALUES(batch_id),
                    encoded_by = VALUES(encoded_by)
            ');
            foreach ($parsedRecords as $rec) {
                $drrmStmt->execute([
                    $eventId, $rec['barangay_id'], $rec['meta']['group'], $rec['meta']['name'],
                    $rec['male'], $rec['female'], $rec['nb'], $batchId, $user['id'],
                ]);
            }
        } else {
            $gadStmt = $pdo->prepare('
                INSERT INTO gad_records (barangay_id, subcategory_id, calendar_year, reporting_period, male_count, female_count, non_binary_count, batch_id, encoded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    male_count = VALUES(male_count),
                    female_count = VALUES(female_count),
                    non_binary_count = VALUES(non_binary_count),
                    batch_id = VALUES(batch_id),
                    encoded_by = VALUES(encoded_by)
            ');
            foreach ($parsedRecords as $rec) {
                $gadStmt->execute([
                    $rec['barangay_id'], (int)$rec['meta']['id'], $calendarYear, $reportingPeriod,
                    $rec['male'], $rec['female'], $rec['nb'], $batchId, $user['id'],
                ]);
            }
        }

        $pdo->commit();
        log_audit('UPLOAD_IMPORTED', $spec['module'], "Imported {$origName} ({$templateCode}): " . count($parsedRecords) . " entries", $user);

        json_response([
            'ok' => true,
            'mode' => 'commit',
            'batch_id' => $batchId,
            'file_name' => $origName,
            'template_code' => $templateCode,
            'rows_read' => $rowsRead,
            'imported_entries' => count($parsedRecords),
            'message' => 'Upload validated and committed to MySQL repository successfully.',
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Database import failed: ' . $e->getMessage(), 500);
    }
}

json_error('Method not allowed.', 405);

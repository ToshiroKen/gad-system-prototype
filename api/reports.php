<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/xlsx_writer.php';

$user = require_login(true);
$pdo = get_db();

$type = clean_str($_GET['type'] ?? 'repository', 40);
$format = clean_str($_GET['format'] ?? 'json', 20);
$year = (int)($_GET['year'] ?? 2026);
$category = clean_str($_GET['category'] ?? '', 20);
$eventId = (int)($_GET['event_id'] ?? 0);

$title = '';
$subtitle = '';
$columns = [];
$rows = [];
$totals = [];

if ($type === 'internal_office') {
    $title = 'City Government of Legazpi — Internal Office Personnel Complement Report';
    $subtitle = "Calendar Year {$year} | 25 City Government Departments & Offices";
    $columns = [
        'No.', 'Department / Office', 'Sector',
        'Perm (M)', 'Perm (F)', 'Perm (NB)',
        'Co-Term (M)', 'Co-Term (F)', 'Co-Term (NB)',
        'Elective (M)', 'Elective (F)', 'Elective (NB)',
        'JO (M)', 'JO (F)', 'JO (NB)',
        'COS (M)', 'COS (F)', 'COS (NB)',
        'Total Male', 'Total Female', 'Total NB', 'Grand Total',
    ];
    $stmt = $pdo->prepare('
        SELECT d.dept_no, d.dept_name, d.sector,
               COALESCE(r.perm_male,0) AS pm, COALESCE(r.perm_female,0) AS pf, COALESCE(r.perm_nb,0) AS pn,
               COALESCE(r.coterm_male,0) AS cm, COALESCE(r.coterm_female,0) AS cf, COALESCE(r.coterm_nb,0) AS cn,
               COALESCE(r.elective_male,0) AS em, COALESCE(r.elective_female,0) AS ef, COALESCE(r.elective_nb,0) AS en,
               COALESCE(r.jo_male,0) AS jm, COALESCE(r.jo_female,0) AS jf, COALESCE(r.jo_nb,0) AS jn,
               COALESCE(r.cos_male,0) AS sm, COALESCE(r.cos_female,0) AS sf, COALESCE(r.cos_nb,0) AS sn,
               COALESCE(r.grand_male,0) AS gm, COALESCE(r.grand_female,0) AS gf, COALESCE(r.grand_nb,0) AS gn,
               COALESCE(r.grand_total,0) AS gt
        FROM departments d
        LEFT JOIN internal_office_records r ON r.department_id = d.id AND r.calendar_year = ?
        ORDER BY d.dept_no ASC
    ');
    $stmt->execute([$year]);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = array_values(array_map(fn($v) => is_numeric($v) ? (int)$v : $v, $r));
    }
} elseif ($type === 'drrm') {
    $evWhere = $eventId > 0 ? 'WHERE e.id = ?' : '';
    $title = 'City Government of Legazpi — DRRM Sex & Age Disaggregated Report (SADD)';
    $subtitle = $eventId > 0 ? "Disaster Event ID #{$eventId}" : 'All Recorded Disaster Events';
    $columns = ['Disaster Event', 'Date', 'Type', 'Barangay', 'Indicator Group', 'Indicator', 'Male', 'Female', 'Non-Binary', 'Total'];
    $sql = "
        SELECT e.disaster_name, e.disaster_date, e.disaster_type, b.label AS barangay,
               r.indicator_group, r.indicator_name,
               r.male_count, r.female_count, r.non_binary_count, r.total_count
        FROM drrm_records r
        JOIN drrm_events e ON e.id = r.event_id
        JOIN barangays b ON b.id = r.barangay_id
        {$evWhere}
        ORDER BY e.disaster_date DESC, b.brgy_no ASC, r.indicator_group ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($eventId > 0 ? [$eventId] : []);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            $r['disaster_name'], $r['disaster_date'], $r['disaster_type'], $r['barangay'],
            $r['indicator_group'], $r['indicator_name'],
            (int)$r['male_count'], (int)$r['female_count'], (int)$r['non_binary_count'], (int)$r['total_count'],
        ];
    }
} elseif ($type === 'executive_summary') {
    $title = 'City Government of Legazpi — Executive Gender-Disaggregated Summary';
    $subtitle = "Calendar Year {$year} | Consolidated Categories 01A–09, DRRM & Internal Office";
    $columns = ['Module / Category', 'Scope', 'Male', 'Female', 'Non-Binary', 'Total'];

    $stmt = $pdo->prepare('
        SELECT c.code AS cat_code, c.name AS cat_name, c.source_office,
               COALESCE(SUM(r.male_count),0) AS m,
               COALESCE(SUM(r.female_count),0) AS f,
               COALESCE(SUM(r.non_binary_count),0) AS n,
               COALESCE(SUM(r.total_count),0) AS t
        FROM gad_categories c
        LEFT JOIN gad_subcategories s ON s.category_id = c.id
        LEFT JOIN gad_records r ON r.subcategory_id = s.id AND r.calendar_year = ?
        GROUP BY c.id, c.code, c.name, c.source_office
        ORDER BY c.code ASC
    ');
    $stmt->execute([$year]);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = ["{$r['cat_code']} - {$r['cat_name']}",$r['source_office'] ?: 'Barangay-level', (int)$r['m'], (int)$r['f'], (int)$r['n'], (int)$r['t']];
    }

    $io = $pdo->prepare('SELECT COALESCE(SUM(grand_male),0) m, COALESCE(SUM(grand_female),0) f, COALESCE(SUM(grand_nb),0) n, COALESCE(SUM(grand_total),0) t FROM internal_office_records WHERE calendar_year = ?');
    $io->execute([$year]);
    $ioRow = $io->fetch();
    $rows[] = ['01.1 - Internal Office Personnel Complement', '25 City Hall Departments', (int)$ioRow['m'], (int)$ioRow['f'], (int)$ioRow['n'], (int)$ioRow['t']];

    $drrm = $pdo->query('SELECT COALESCE(SUM(male_count),0) m, COALESCE(SUM(female_count),0) f, COALESCE(SUM(non_binary_count),0) n, COALESCE(SUM(total_count),0) t FROM drrm_records WHERE indicator_name = \'Total Evacuees\'')->fetch();
    $rows[] = ['10 - DRRM Total Evacuees (All Events)', 'Disaster Response SADD', (int)$drrm['m'], (int)$drrm['f'], (int)$drrm['n'], (int)$drrm['t']];
} else {
    // Central Repository detailed report
    $title = 'City Government of Legazpi — GAD Central Repository Statistical Report';
    $subtitle = "Calendar Year {$year}" . ($category !== '' ? " | Category {$category}" : ' | All Categories (01A–09)');
    $columns = ['Category', 'Group Header', 'Sub-Category', 'Barangay', 'Year', 'Period', 'Male', 'Female', 'Non-Binary', 'Total'];
    $where = ['r.calendar_year = ?'];
    $params = [$year];
    if ($category !== '') {
        $where[] = 'c.code = ?';
        $params[] = $category;
    }
    $sql = '
        SELECT c.code AS cat_code, c.name AS cat_name, s.group_header, s.name AS subcat,
               b.label AS barangay, r.calendar_year, r.reporting_period,
               r.male_count, r.female_count, r.non_binary_count, r.total_count
        FROM gad_records r
        JOIN barangays b ON b.id = r.barangay_id
        JOIN gad_subcategories s ON s.id = r.subcategory_id
        JOIN gad_categories c ON c.id = s.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.code ASC, s.sort_order ASC, b.brgy_no ASC
    ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [
            "{$r['cat_code']} - {$r['cat_name']}", $r['group_header'], $r['subcat'], $r['barangay'],
            // A year is a label, not a count: as a string it is never shown with a thousands separator.
            (string)$r['calendar_year'], $r['reporting_period'],
            (int)$r['male_count'], (int)$r['female_count'], (int)$r['non_binary_count'], (int)$r['total_count'],
        ];
    }
}

if ($format === 'csv') {
    log_audit('EXPORT_CSV', 'reports', "Exported {$type} CSV report (year={$year})", $user);
    $fname = 'Legazpi_GAD_' . $type . '_' . $year . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    // Explicit escape char: PHP 8.4 deprecates relying on the default (same output as before).
    $csvLine = static fn (array $fields): int|false => fputcsv($out, $fields, ',', '"', '\\');
    $csvLine([$title]);
    $csvLine([$subtitle . ' | Generated: ' . date('Y-m-d H:i')]);
    $csvLine([]);
    $csvLine($columns);
    foreach ($rows as $row) {
        $csvLine($row);
    }
    fclose($out);
    exit;
}

if ($format === 'xlsx') {
    log_audit('EXPORT_XLSX', 'reports', "Exported {$type} XLSX report (year={$year})", $user);
    $sheetRows = array_merge([[$title], [$subtitle], $columns], $rows);
    $bin = generate_xlsx_binary([
        ['name' => ucfirst(str_replace('_', ' ', $type)), 'header_rows' => 3, 'rows' => $sheetRows],
    ]);
    $fname = 'Legazpi_GAD_' . $type . '_' . $year . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    header('Content-Length: ' . strlen($bin));
    echo $bin;
    exit;
}

json_response([
    'ok' => true,
    'title' => $title,
    'subtitle' => $subtitle,
    'generated_at' => date('Y-m-d H:i:s'),
    'generated_by' => $user['full_name'],
    'columns' => $columns,
    'rows' => $rows,
    'row_count' => count($rows),
]);

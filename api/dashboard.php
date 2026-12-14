<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_login(true);
$pdo = get_db();

$year = (int)($_GET['year'] ?? 2026);
if ($year < 2000 || $year > 2100) {
    $year = 2026;
}

// 1. Overall GAD Repository KPIs (Categories 01A - 09)
$stmt = $pdo->prepare('
    SELECT
        COUNT(*) AS record_count,
        COUNT(DISTINCT barangay_id) AS barangay_coverage,
        COALESCE(SUM(male_count), 0) AS total_male,
        COALESCE(SUM(female_count), 0) AS total_female,
        COALESCE(SUM(non_binary_count), 0) AS total_nb,
        COALESCE(SUM(total_count), 0) AS grand_total
    FROM gad_records
    WHERE calendar_year = ?
');
$stmt->execute([$year]);
$repoKpi = $stmt->fetch() ?: [];

// 2. Category Breakdown
$stmtCat = $pdo->prepare('
    SELECT
        c.code,
        c.name,
        c.priority_tier,
        COALESCE(SUM(r.male_count), 0) AS male_count,
        COALESCE(SUM(r.female_count), 0) AS female_count,
        COALESCE(SUM(r.non_binary_count), 0) AS non_binary_count,
        COALESCE(SUM(r.total_count), 0) AS total_count,
        COUNT(r.id) AS entries
    FROM gad_categories c
    LEFT JOIN gad_subcategories s ON s.category_id = c.id
    LEFT JOIN gad_records r ON r.subcategory_id = s.id AND r.calendar_year = ?
    GROUP BY c.id, c.code, c.name, c.priority_tier
    ORDER BY c.code ASC
');
$stmtCat->execute([$year]);
$categoryBreakdown = $stmtCat->fetchAll();

// 3. Top 10 Barangays by Total Population (Category 06 -> Total Population) or overall records
$stmtTopBrgy = $pdo->prepare('
    SELECT
        b.brgy_no,
        b.label,
        COALESCE(SUM(r.male_count), 0) AS male_count,
        COALESCE(SUM(r.female_count), 0) AS female_count,
        COALESCE(SUM(r.non_binary_count), 0) AS non_binary_count,
        COALESCE(SUM(r.total_count), 0) AS total_count
    FROM barangays b
    JOIN gad_records r ON r.barangay_id = b.id AND r.calendar_year = ?
    JOIN gad_subcategories s ON r.subcategory_id = s.id
    JOIN gad_categories c ON s.category_id = c.id
    WHERE c.code = \'06\' AND s.name = \'Total Population\'
    GROUP BY b.id, b.brgy_no, b.label
    ORDER BY total_count DESC
    LIMIT 10
');
$stmtTopBrgy->execute([$year]);
$topBarangays = $stmtTopBrgy->fetchAll();

// 4. Separate Module 1: DRRM Summary
$drrmEventsCount = (int)$pdo->query('SELECT COUNT(*) FROM drrm_events')->fetchColumn();
$drrmTotals = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN indicator_name = 'Total Evacuees' THEN male_count ELSE 0 END), 0) AS evac_male,
        COALESCE(SUM(CASE WHEN indicator_name = 'Total Evacuees' THEN female_count ELSE 0 END), 0) AS evac_female,
        COALESCE(SUM(CASE WHEN indicator_name = 'Total Evacuees' THEN non_binary_count ELSE 0 END), 0) AS evac_nb,
        COALESCE(SUM(CASE WHEN indicator_name = 'Total Evacuees' THEN total_count ELSE 0 END), 0) AS evac_total,
        COALESCE(SUM(CASE WHEN indicator_group = 'RELIEF & RECOVERY (BY HH HEAD SEX)' THEN total_count ELSE 0 END), 0) AS relief_total
    FROM drrm_records
")->fetch() ?: [];

$latestEvents = $pdo->query("
    SELECT e.id, e.disaster_name, e.disaster_type, e.disaster_date, e.alert_level, e.status,
           COALESCE(SUM(CASE WHEN r.indicator_name = 'Total Evacuees' THEN r.total_count ELSE 0 END), 0) AS total_evacuees
    FROM drrm_events e
    LEFT JOIN drrm_records r ON r.event_id = e.id
    GROUP BY e.id
    ORDER BY e.disaster_date DESC
    LIMIT 5
")->fetchAll();

// 5. Separate Module 2: Internal_Office Summary
$stmtIO = $pdo->prepare('
    SELECT
        COUNT(DISTINCT department_id) AS dept_count,
        COALESCE(SUM(grand_male), 0) AS male_count,
        COALESCE(SUM(grand_female), 0) AS female_count,
        COALESCE(SUM(grand_nb), 0) AS non_binary_count,
        COALESCE(SUM(grand_total), 0) AS grand_total,
        COALESCE(SUM(perm_male + perm_female + perm_nb), 0) AS permanent_total,
        COALESCE(SUM(jo_male + jo_female + jo_nb), 0) AS jo_total,
        COALESCE(SUM(cos_male + cos_female + cos_nb), 0) AS cos_total
    FROM internal_office_records
    WHERE calendar_year = ?
');
$stmtIO->execute([$year]);
$internalSummary = $stmtIO->fetch() ?: [];

// 6. Recent Upload Batches
$recentUploads = $pdo->query('
    SELECT b.id, b.module, b.category_code, b.file_name, b.calendar_year, b.valid_rows_imported, b.error_count, b.status, b.created_at,
           u.full_name AS uploader_name
    FROM upload_batches b
    LEFT JOIN users u ON u.id = b.uploaded_by
    ORDER BY b.created_at DESC
    LIMIT 6
')->fetchAll();

// 7. Available Years
$years = $pdo->query('SELECT DISTINCT calendar_year FROM gad_records UNION SELECT DISTINCT calendar_year FROM internal_office_records ORDER BY calendar_year DESC')->fetchAll(PDO::FETCH_COLUMN);
if (empty($years)) {
    $years = [2026];
}

json_response([
    'ok' => true,
    'year' => $year,
    'available_years' => array_map('intval', $years),
    'repository_kpi' => $repoKpi,
    'category_breakdown' => $categoryBreakdown,
    'top_barangays' => $topBarangays,
    'drrm_summary' => array_merge(['event_count' => $drrmEventsCount], $drrmTotals, ['recent_events' => $latestEvents]),
    'internal_office_summary' => $internalSummary,
    'recent_uploads' => $recentUploads,
]);

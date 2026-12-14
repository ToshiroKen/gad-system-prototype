<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = get_db();

if ($method === 'GET') {
    $admin = require_role(['admin'], true);
    $action = $_GET['action'] ?? 'audit';

    if ($action === 'download_json') {
        $tables = ['barangays', 'departments', 'gad_categories', 'gad_subcategories', 'upload_batches', 'gad_records', 'drrm_events', 'drrm_records', 'internal_office_records'];
        $dump = [
            'system' => APP_NAME,
            'exported_at' => date('c'),
            'exported_by' => $admin['username'],
            'tables' => [],
        ];
        foreach ($tables as $tbl) {
            $dump['tables'][$tbl] = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll();
        }
        log_audit('BACKUP_JSON', 'backup', 'Downloaded full JSON database backup', $admin);
        $json = json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $fname = 'legazpi_gad_backup_' . date('Ymd_His') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . strlen($json));
        echo $json;
        exit;
    }

    if ($action === 'download_sql') {
        $tables = ['upload_batches', 'gad_records', 'drrm_events', 'drrm_records', 'internal_office_records', 'audit_logs'];
        $sql = "-- Legazpi GAD System Data Backup (MySQL import format)\n-- Generated: " . date('Y-m-d H:i:s') . "\n\nUSE `" . DB_NAME . "`;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
        foreach ($tables as $tbl) {
            $rows = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll();
            $sql .= "-- Table: {$tbl} (" . count($rows) . " rows)\n";
            if (empty($rows)) {
                continue;
            }
            $cols = array_keys($rows[0]);
            // Skip generated columns
            $skipCols = ['total_count', 'grand_male', 'grand_female', 'grand_nb', 'grand_total'];
            $insertCols = array_values(array_diff($cols, $skipCols));
            $colList = implode('`, `', $insertCols);
            foreach ($rows as $row) {
                $vals = [];
                foreach ($insertCols as $c) {
                    $v = $row[$c];
                    $vals[] = $v === null ? 'NULL' : $pdo->quote((string)$v);
                }
                $sql .= "REPLACE INTO `{$tbl}` (`{$colList}`) VALUES (" . implode(', ', $vals) . ");\n";
            }
            $sql .= "\n";
        }
        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        log_audit('BACKUP_SQL', 'backup', 'Downloaded SQL backup dump', $admin);
        $fname = 'legazpi_gad_backup_' . date('Ymd_His') . '.sql';
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . strlen($sql));
        echo $sql;
        exit;
    }

    $logs = $pdo->query('SELECT * FROM audit_logs ORDER BY created_at DESC, id DESC LIMIT 60')->fetchAll();
    $stats = [
        'gad_records' => (int)$pdo->query('SELECT COUNT(*) FROM gad_records')->fetchColumn(),
        'drrm_events' => (int)$pdo->query('SELECT COUNT(*) FROM drrm_events')->fetchColumn(),
        'drrm_records' => (int)$pdo->query('SELECT COUNT(*) FROM drrm_records')->fetchColumn(),
        'internal_office_records' => (int)$pdo->query('SELECT COUNT(*) FROM internal_office_records')->fetchColumn(),
        'upload_batches' => (int)$pdo->query('SELECT COUNT(*) FROM upload_batches')->fetchColumn(),
    ];
    json_response(['ok' => true, 'logs' => $logs, 'stats' => $stats]);
}

if ($method === 'POST') {
    $admin = require_role(['admin'], true);
    verify_csrf();
    demo_lock_refuse();

    // JSON action (e.g., cleanup_sample_data) vs multipart backup file restore
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($contentType, 'application/json')) {
        $input = get_json_input();
        $action = $input['action'] ?? '';
        if ($action === 'cleanup_sample_data') {
            $confirm = trim((string)($input['confirm_phrase'] ?? ''));
            $removeDemoUsers = !empty($input['remove_demo_users']);
            if ($confirm !== 'CLEANUP') {
                json_error('Confirmation failed. Type CLEANUP exactly to proceed.', 422);
            }

            $pdo->beginTransaction();
            try {
                $deletedCounts = [];
                foreach (['gad_records', 'drrm_records', 'drrm_events', 'internal_office_records', 'upload_batches'] as $tbl) {
                    $deletedCounts[$tbl] = (int)$pdo->exec("DELETE FROM `{$tbl}`");
                }
                if ($removeDemoUsers) {
                    $stmtDemo = $pdo->prepare("DELETE FROM `users` WHERE `username` IN ('staff', 'viewer') AND `id` != ?");
                    $stmtDemo->execute([$admin['id']]);
                    $deletedCounts['demo_users'] = $stmtDemo->rowCount();
                }
                $pdo->commit();

                // Reset auto-increment counters cleanly outside transaction
                foreach (['gad_records', 'drrm_records', 'drrm_events', 'internal_office_records', 'upload_batches'] as $tbl) {
                    db_reset_autoincrement($pdo, $tbl);
                }

                $summary = 'Cleared sample data for client handover (' . json_encode($deletedCounts) . '); preserved 40 barangays, 25 departments, categories, and admin account.';
                log_audit('HANDOVER_CLEANUP', 'backup', $summary, $admin);
                json_response([
                    'ok' => true,
                    'deleted' => $deletedCounts,
                    'message' => 'Sample data cleared successfully. Reference lists (40 barangays, 25 departments, categories) were preserved.',
                ]);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                json_error('Cleanup failed: ' . $e->getMessage(), 500);
            }
        }
        json_error('Unsupported backup/maintenance action.', 400);
    }

    if (empty($_FILES['backup_file']) || ($_FILES['backup_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_error('Please select a valid JSON backup file to restore.', 422);
    }

    $raw = file_get_contents($_FILES['backup_file']['tmp_name']);
    $data = json_decode((string)$raw, true);
    if (!is_array($data) || empty($data['tables']) || !is_array($data['tables'])) {
        json_error('Invalid backup JSON format.', 422);
    }

    db_fk_checks($pdo, false);
    $pdo->beginTransaction();
    try {
        $restored = 0;

        if (!empty($data['tables']['drrm_events'])) {
            $stmt = $pdo->prepare('REPLACE INTO drrm_events (id, disaster_name, disaster_type, disaster_date, alert_level, status, remarks, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($data['tables']['drrm_events'] as $r) {
                $stmt->execute([$r['id'], $r['disaster_name'], $r['disaster_type'], $r['disaster_date'], $r['alert_level'], $r['status'], $r['remarks'], $r['created_by']]);
                $restored++;
            }
        }
        if (!empty($data['tables']['gad_records'])) {
            $stmt = $pdo->prepare('REPLACE INTO gad_records (id, barangay_id, subcategory_id, calendar_year, reporting_period, male_count, female_count, non_binary_count, batch_id, encoded_by, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($data['tables']['gad_records'] as $r) {
                $stmt->execute([$r['id'], $r['barangay_id'], $r['subcategory_id'], $r['calendar_year'], $r['reporting_period'], $r['male_count'], $r['female_count'], $r['non_binary_count'], $r['batch_id'], $r['encoded_by'], $r['remarks']]);
                $restored++;
            }
        }
        if (!empty($data['tables']['drrm_records'])) {
            $stmt = $pdo->prepare('REPLACE INTO drrm_records (id, event_id, barangay_id, indicator_group, indicator_name, male_count, female_count, non_binary_count, batch_id, encoded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($data['tables']['drrm_records'] as $r) {
                $stmt->execute([$r['id'], $r['event_id'], $r['barangay_id'], $r['indicator_group'], $r['indicator_name'], $r['male_count'], $r['female_count'], $r['non_binary_count'], $r['batch_id'], $r['encoded_by']]);
                $restored++;
            }
        }
        if (!empty($data['tables']['internal_office_records'])) {
            $stmt = $pdo->prepare('REPLACE INTO internal_office_records (id, department_id, calendar_year, reporting_period, perm_male, perm_female, perm_nb, coterm_male, coterm_female, coterm_nb, elective_male, elective_female, elective_nb, jo_male, jo_female, jo_nb, cos_male, cos_female, cos_nb, batch_id, encoded_by, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($data['tables']['internal_office_records'] as $r) {
                $stmt->execute([
                    $r['id'], $r['department_id'], $r['calendar_year'], $r['reporting_period'],
                    $r['perm_male'], $r['perm_female'], $r['perm_nb'],
                    $r['coterm_male'], $r['coterm_female'], $r['coterm_nb'],
                    $r['elective_male'], $r['elective_female'], $r['elective_nb'],
                    $r['jo_male'], $r['jo_female'], $r['jo_nb'],
                    $r['cos_male'], $r['cos_female'], $r['cos_nb'],
                    $r['batch_id'], $r['encoded_by'], $r['remarks'],
                ]);
                $restored++;
            }
        }

        $pdo->commit();
        db_fk_checks($pdo, true);
        log_audit('RESTORE_JSON', 'backup', "Restored {$restored} rows from JSON backup", $admin);
        json_response(['ok' => true, 'restored_rows' => $restored, 'message' => "Backup restored successfully ({$restored} records)."]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        db_fk_checks($pdo, true);
        json_error('Restore failed: ' . $e->getMessage(), 500);
    }
}

json_error('Method not allowed.', 405);

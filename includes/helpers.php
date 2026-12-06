<?php
declare(strict_types=1);

/**
 * Shared Request/Response, Validation, and Formatting Helpers
 */

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): never
{
    json_response(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}

function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function clean_str(?string $value, int $maxLen = 255): string
{
    $v = trim((string)($value ?? ''));
    if (mb_strlen($v, 'UTF-8') > $maxLen) {
        $v = mb_substr($v, 0, $maxLen, 'UTF-8');
    }
    return $v;
}

function parse_non_negative_int(mixed $val): ?int
{
    if ($val === null || $val === '') {
        return 0;
    }
    if (is_int($val)) {
        return $val >= 0 ? $val : null;
    }
    if (is_float($val)) {
        if ($val < 0 || floor($val) !== $val) {
            return null;
        }
        return (int)$val;
    }
    $str = str_replace([',', ' '], '', trim((string)$val));
    if ($str === '' || $str === '-') {
        return 0;
    }
    if (!preg_match('/^\d+$/', $str)) {
        return null;
    }
    return (int)$str;
}

function normalize_label(string $label): string
{
    $s = mb_strtolower(trim($label), 'UTF-8');
    $s = preg_replace('/\s+/', ' ', $s);
    $s = str_replace(['’', '‘', '`'], "'", $s);
    $s = str_replace(['–', '—'], '-', $s);
    return $s;
}

function ensure_storage_dirs(): void
{
    foreach ([UPLOAD_TEMP_DIR, BACKUP_DIR] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
}

function e(?string $str): string
{
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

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

/**
 * Explains why parse_non_negative_int() refused a value, naming the field, so the user
 * sees "cannot be negative" for -5 rather than a generic invalid-number message.
 */
function count_error_message(mixed $val, string $field): string
{
    $raw = trim((string)(is_scalar($val) ? $val : ''));
    $shown = mb_substr($raw, 0, 20, 'UTF-8');
    $num = str_replace([',', ' '], '', $raw);
    if (is_numeric($num) && (float)$num < 0) {
        return "{$field} cannot be negative (got {$shown}). Enter 0 or a positive whole number.";
    }
    if (is_numeric($num)) {
        return "{$field} must be a whole number, without decimals (got {$shown}).";
    }
    return "{$field} must be a whole number (got '{$shown}').";
}

/**
 * Parses each labelled raw count; ends the request with 422 and a per-field message on the first bad one.
 * @param array<string, mixed> $labelled label => raw value
 * @return array<string, int> label => parsed count
 */
function require_counts(array $labelled): array
{
    $out = [];
    foreach ($labelled as $label => $raw) {
        $v = parse_non_negative_int($raw);
        if ($v === null) {
            json_error(count_error_message($raw, (string)$label), 422);
        }
        $out[$label] = $v;
    }
    return $out;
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

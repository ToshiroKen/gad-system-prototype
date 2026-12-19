<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session_store.php';

/**
 * Session Initialization, CSRF Protection, RBAC, and Audit Logging
 */

function init_session(): void
{
    if (session_driver() === 'cookie') {
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    if (session_driver() === 'cookie') {
        return auth_user_get();
    }
    init_session();
    return $_SESSION['user'] ?? null;
}

function csrf_token(): string
{
    if (session_driver() === 'cookie') {
        return csrf_value();
    }
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (session_driver() === 'cookie') {
        $valid = csrf_matches((string)$token);
    } else {
        init_session();
        $valid = !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
    }
    if (!$valid) {
        json_error('Invalid or expired CSRF security token. Please refresh the page.', 403);
    }
}

function require_login(bool $isApi = true): array
{
    $user = current_user();
    if (!$user) {
        if ($isApi) {
            json_error('Authentication required. Please log in.', 401);
        }
        header('Location: index.php');
        exit;
    }
    return $user;
}

/**
 * Role hierarchy: admin > staff > viewer
 */
function require_role(array $allowedRoles, bool $isApi = true): array
{
    $user = require_login($isApi);
    if (!in_array($user['role'], $allowedRoles, true)) {
        if ($isApi) {
            json_error('Access denied. Your role (' . $user['role'] . ') does not have permission for this action.', 403);
        }
        http_response_code(403);
        require_once __DIR__ . '/layout.php';
        render_forbidden_page($user);
        exit;
    }
    return $user;
}

function log_audit(string $action, string $module, string $details, ?array $user = null): void
{
    try {
        $pdo = get_db();
        $u = $user ?? current_user();
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, username, action, module, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $u['id'] ?? null,
            $u['username'] ?? 'system',
            clean_str($action, 80),
            clean_str($module, 60),
            $details,
            db_driver() === 'json' ? null : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
        ]);
    } catch (Throwable) {
        // Do not break primary workflow if audit table is unavailable
    }
}

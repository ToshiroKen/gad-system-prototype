<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = get_db();

if ($method === 'GET') {
    require_role(['admin'], true);
    $users = $pdo->query('SELECT id, username, full_name, office_position, email, role, is_active, last_login_at, created_at FROM users ORDER BY id ASC')->fetchAll();
    json_response(['ok' => true, 'users' => $users]);
}

if ($method === 'POST') {
    $admin = require_role(['admin'], true);
    verify_csrf();
    demo_lock_refuse();
    $input = get_json_input();
    $action = $input['action'] ?? 'create';

    if ($action === 'create') {
        $username = clean_str($input['username'] ?? '', 60);
        $fullName = clean_str($input['full_name'] ?? '', 120);
        $position = clean_str($input['office_position'] ?? 'GAD Staff', 120);
        $email = clean_str($input['email'] ?? '', 150);
        $role = clean_str($input['role'] ?? 'staff', 20);
        $password = (string)($input['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $username)) {
            json_error('Username must be 3–40 alphanumeric/dot/dash/underscore characters.', 422);
        }
        if ($fullName === '' || strlen($password) < 8) {
            json_error('Full name and a password of at least 8 characters are required.', 422);
        }
        if (!in_array($role, ['admin', 'staff', 'viewer'], true)) {
            json_error('Invalid role specified.', 422);
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $chk->execute([$username]);
        if ($chk->fetch()) {
            json_error('Username already exists.', 409);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (username, full_name, office_position, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
        $stmt->execute([$username, $fullName, $position, $email, $hash, $role]);
        log_audit('CREATE_USER', 'admin', "Created user {$username} ({$role})", $admin);
        json_response(['ok' => true, 'message' => "User '{$username}' created successfully."]);
    }

    if ($action === 'toggle_active') {
        $targetId = (int)($input['user_id'] ?? 0);
        if ($targetId === (int)$admin['id']) {
            json_error('You cannot deactivate your own active admin account.', 422);
        }
        $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$targetId]);
        log_audit('TOGGLE_USER_STATUS', 'admin', "Toggled active status for user_id={$targetId}", $admin);
        json_response(['ok' => true, 'message' => 'User account status updated.']);
    }

    if ($action === 'update_role') {
        $targetId = (int)($input['user_id'] ?? 0);
        $role = clean_str($input['role'] ?? '', 20);
        if (!in_array($role, ['admin', 'staff', 'viewer'], true)) {
            json_error('Invalid role.', 422);
        }
        if ($targetId === (int)$admin['id'] && $role !== 'admin') {
            json_error('You cannot demote your own current admin session.', 422);
        }
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $targetId]);
        log_audit('UPDATE_USER_ROLE', 'admin', "Changed role for user_id={$targetId} to {$role}", $admin);
        json_response(['ok' => true, 'message' => 'User role updated.']);
    }

    if ($action === 'reset_password') {
        $targetId = (int)($input['user_id'] ?? 0);
        $password = (string)($input['password'] ?? '');
        if (strlen($password) < 8) {
            json_error('New password must be at least 8 characters.', 422);
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $targetId]);
        log_audit('RESET_PASSWORD', 'admin', "Reset password for user_id={$targetId}", $admin);
        json_response(['ok' => true, 'message' => 'Password reset successfully.']);
    }

    json_error('Unsupported user management action.', 400);
}

json_error('Method not allowed.', 405);

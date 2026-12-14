<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    $user = current_user();
    json_response([
        'ok' => true,
        'authenticated' => $user !== null,
        'user' => $user,
        'csrf_token' => csrf_token(),
    ]);
}

if ($method === 'POST') {
    $input = get_json_input();
    $action = $input['action'] ?? $action;

    if ($action === 'logout') {
        $u = current_user();
        if ($u) {
            log_audit('LOGOUT', 'auth', 'User signed out', $u);
        }
        if (session_driver() === 'cookie') {
            auth_clear();
        } else {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
        }
        json_response(['ok' => true, 'message' => 'Signed out successfully.']);
    }

    if ($action === 'login') {
        verify_csrf();
        $username = clean_str($input['username'] ?? '', 60);
        $password = (string)($input['password'] ?? '');

        if ($username === '' || $password === '') {
            json_error('Username and password are required.', 422);
        }

        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, username, full_name, office_position, email, password_hash, role, is_active FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            if (db_driver() === 'json') {
                log_audit('LOGIN_FAILED', 'auth', 'Failed login attempt: username withheld on the public demo', ['id' => null]);
            } else {
                log_audit('LOGIN_FAILED', 'auth', 'Failed login attempt for username: ' . $username, ['id' => null, 'username' => $username]);
            }
            json_error('Invalid username or password.', 401);
        }

        if ((int)$user['is_active'] !== 1) {
            json_error('This account has been deactivated. Please contact the GAD Administrator.', 403);
        }

        $sessionUser = [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'office_position' => $user['office_position'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        if (session_driver() === 'cookie') {
            auth_user_set($sessionUser);
            $csrf = csrf_value(true);
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = $sessionUser;
        }

        $pdo->prepare('UPDATE users SET last_login_at = ' . db_now_sql() . ' WHERE id = ?')->execute([$user['id']]);
        log_audit('LOGIN_SUCCESS', 'auth', 'User logged in (' . $user['role'] . ')', $sessionUser);

        json_response([
            'ok' => true,
            'user' => $sessionUser,
            'csrf_token' => $csrf ?? csrf_token(),
        ]);
    }

    json_error('Unsupported auth action.', 400);
}

json_error('Method not allowed.', 405);

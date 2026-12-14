<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Signed-cookie session store (GAD_SESSION_DRIVER=cookie).
 *
 * Login state lives in two HMAC-signed cookies, so any serverless instance can verify it:
 *   GAD_AUTH = base64url(json{uid,iat,exp}) . base64url(hmac)
 *   GAD_CSRF = 64-hex nonce . base64url(hmac)
 * The cookie only names the user. Role and active flag are read from the database on every request.
 */

const AUTH_COOKIE = 'GAD_AUTH';
const CSRF_COOKIE = 'GAD_CSRF';
const SESSION_SECRET_MIN_BYTES = 32;

function session_driver(): string
{
    if (GAD_SESSION_DRIVER !== 'cookie' && GAD_SESSION_DRIVER !== 'php') {
        throw new RuntimeException("GAD_SESSION_DRIVER must be 'cookie' or 'php', got '" . GAD_SESSION_DRIVER . "'");
    }
    return GAD_SESSION_DRIVER;
}

function session_secret(): string
{
    if (strlen(GAD_SESSION_SECRET) < SESSION_SECRET_MIN_BYTES) {
        throw new RuntimeException('GAD_SESSION_SECRET is not set (cookie sessions need a secret of at least 32 characters)');
    }
    return GAD_SESSION_SECRET;
}

/** Renders a session configuration failure as a 500: JSON on APIs, plain text on pages. */
function session_render_failure(Throwable $e): never
{
    http_response_code(500);
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_SLASHES);
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Session configuration error: ' . $e->getMessage();
    exit;
}

function session_active_secret(): string
{
    try {
        return session_secret();
    } catch (RuntimeException $e) {
        session_render_failure($e);
    }
}

function session_b64url_encode(string $raw): string
{
    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

function session_b64url_decode(string $text): ?string
{
    if ($text === '' || preg_match('/^[A-Za-z0-9_-]+$/', $text) !== 1) {
        return null;
    }
    $decoded = base64_decode(strtr($text, '-_', '+/'), true);
    return $decoded === false ? null : $decoded;
}

function session_mac(string $data, string $secret): string
{
    return session_b64url_encode(hash_hmac('sha256', $data, $secret, true));
}

/** @param array<string, int> $claims */
function session_token_sign(array $claims, string $secret): string
{
    $payload = session_b64url_encode(json_encode($claims, JSON_THROW_ON_ERROR));
    return $payload . '.' . session_mac($payload, $secret);
}

/**
 * Returns the claims when the token is well formed, correctly signed and unexpired; otherwise null.
 *
 * @return array{uid: int, iat: int, exp: int}|null
 */
function session_token_verify(string $token, string $secret, ?int $now = null): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return null;
    }
    [$payload, $givenMac] = $parts;
    $expected = session_mac($payload, $secret);
    if (!hash_equals($expected, $givenMac)) {
        return null;
    }
    $json = session_b64url_decode($payload);
    $claims = $json === null ? null : json_decode($json, true);
    if (!is_array($claims) || !is_int($claims['uid'] ?? null) || !is_int($claims['iat'] ?? null) || !is_int($claims['exp'] ?? null)) {
        return null;
    }
    if ($claims['exp'] < ($now ?? time())) {
        return null;
    }
    return ['uid' => $claims['uid'], 'iat' => $claims['iat'], 'exp' => $claims['exp']];
}

/** Returns the nonce when the CSRF cookie value is well formed and correctly signed; otherwise null. */
function session_csrf_verify(string $cookie, string $secret): ?string
{
    $parts = explode('.', $cookie);
    if (count($parts) !== 2 || preg_match('/^[0-9a-f]{64}$/', $parts[0]) !== 1) {
        return null;
    }
    if (!hash_equals(session_mac($parts[0], $secret), $parts[1])) {
        return null;
    }
    return $parts[0];
}

function session_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function session_cookie_write(string $name, string $value, int $expires): void
{
    $sent = setcookie($name, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => session_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!$sent) {
        throw new RuntimeException("Could not set the {$name} cookie (output already started)");
    }
    if ($value === '') {
        unset($_COOKIE[$name]);
    } else {
        $_COOKIE[$name] = $value;
    }
}

/** Logged-in user for this request, or null. Role and active flag always come from the database. */
function auth_user_get(): ?array
{
    $cookie = $_COOKIE[AUTH_COOKIE] ?? '';
    if (!is_string($cookie) || $cookie === '') {
        return null;
    }
    $claims = session_token_verify($cookie, session_active_secret());
    if ($claims === null) {
        auth_clear();
        return null;
    }

    $stmt = get_db()->prepare('SELECT id, username, full_name, office_position, email, role, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$claims['uid']]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['is_active'] !== 1) {
        auth_clear();
        return null;
    }

    return [
        'id' => (int)$row['id'],
        'username' => $row['username'],
        'full_name' => $row['full_name'],
        'office_position' => $row['office_position'],
        'email' => $row['email'],
        'role' => $row['role'],
    ];
}

/** Starts a login for $user['id']. Call before any output. */
function auth_user_set(array $user): void
{
    $now = time();
    $exp = $now + SESSION_LIFETIME;
    $token = session_token_sign(['uid' => (int)$user['id'], 'iat' => $now, 'exp' => $exp], session_active_secret());
    session_cookie_write(AUTH_COOKIE, $token, $exp);
}

/** Ends the login and drops the CSRF nonce. */
function auth_clear(): void
{
    session_cookie_write(AUTH_COOKIE, '', time() - 42000);
    session_cookie_write(CSRF_COOKIE, '', time() - 42000);
}

/** CSRF nonce for this browser. $rotate = true issues a fresh one (used at login). */
function csrf_value(bool $rotate = false): string
{
    $secret = session_active_secret();
    $cookie = $_COOKIE[CSRF_COOKIE] ?? '';
    if (!$rotate && is_string($cookie)) {
        $nonce = session_csrf_verify($cookie, $secret);
        if ($nonce !== null) {
            return $nonce;
        }
    }
    $nonce = bin2hex(random_bytes(32));
    session_cookie_write(CSRF_COOKIE, $nonce . '.' . session_mac($nonce, $secret), time() + SESSION_LIFETIME);
    return $nonce;
}

/** Whether $token matches the nonce in the signed CSRF cookie. */
function csrf_matches(string $token): bool
{
    $cookie = $_COOKIE[CSRF_COOKIE] ?? '';
    if (!is_string($cookie) || $cookie === '') {
        return false;
    }
    $nonce = session_csrf_verify($cookie, session_active_secret());
    return $nonce !== null && hash_equals($nonce, $token);
}

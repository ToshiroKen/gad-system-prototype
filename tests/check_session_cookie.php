<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Checks for the signed-cookie session store.
 *
 * Usage: php tests/check_session_cookie.php [--impl <path to session_store.php>]
 * Prints "OK <check>" or "FAIL <check>" per check. Exit 0 when all pass, 1 otherwise.
 * --impl swaps in another copy of session_store.php (used to prove the tamper checks can fail).
 */

$impl = dirname(__DIR__) . '/includes/session_store.php';
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--impl' && isset($args[$i + 1])) {
        $resolved = realpath($args[++$i]);
        if ($resolved === false) {
            fwrite(STDOUT, "FAIL --impl path not found\n");
            exit(1);
        }
        $impl = $resolved;
    }
}

require_once $impl;

$failures = 0;

function report(string $check, bool $passed): void
{
    global $failures;
    if (!$passed) {
        $failures++;
    }
    fwrite(STDOUT, ($passed ? 'OK ' : 'FAIL ') . $check . "\n");
}

/**
 * Runs PHP code in a child process with exactly the given environment.
 *
 * @param array<string, string> $env
 */
function run_php(string $code, array $env): string
{
    $proc = proc_open(
        [PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=1', '-r', $code],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        dirname(__DIR__),
        $env
    );
    if (!is_resource($proc)) {
        throw new RuntimeException('Could not start the PHP child process');
    }
    $out = (string)stream_get_contents($pipes[1]) . (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    return trim($out);
}

$secret = bin2hex(random_bytes(24));
$otherSecret = bin2hex(random_bytes(24));
$now = time();
$claims = ['uid' => 7, 'iat' => $now, 'exp' => $now + 3600];
$token = session_token_sign($claims, $secret);

$verified = session_token_verify($token, $secret, $now);
report('round trip', $verified !== null && $verified['uid'] === 7 && $verified['exp'] === $now + 3600);

[$payload, $mac] = explode('.', $token);
$forgedPayload = session_b64url_encode(json_encode(['uid' => 1, 'iat' => $now, 'exp' => $now + 3600], JSON_THROW_ON_ERROR));
report('tampered payload rejected', session_token_verify($forgedPayload . '.' . $mac, $secret, $now) === null);

$flippedMac = substr($mac, 0, -1) . ($mac[strlen($mac) - 1] === 'A' ? 'B' : 'A');
report('tampered MAC rejected', session_token_verify($payload . '.' . $flippedMac, $secret, $now) === null);

$expired = session_token_sign(['uid' => 7, 'iat' => $now - 7200, 'exp' => $now - 10], $secret);
report('expired rejected', session_token_verify($expired, $secret, $now) === null);

report('wrong secret rejected', session_token_verify($token, $otherSecret, $now) === null);

$childCode = 'require ' . var_export($impl, true) . '; try { session_secret(); echo "NOTHROW"; } catch (RuntimeException $e) { echo "THROWS:" . $e->getMessage(); }';
$basePath = (string)getenv('PATH');
$unset = run_php($childCode, ['PATH' => $basePath]);
$short = run_php($childCode, ['PATH' => $basePath, 'GAD_SESSION_SECRET' => str_repeat('a', 31)]);
$fine = run_php($childCode, ['PATH' => $basePath, 'GAD_SESSION_SECRET' => str_repeat('a', 32)]);
report(
    'cookie mode without a 32-char secret throws',
    str_starts_with($unset, 'THROWS:') && str_contains($unset, 'at least 32')
        && str_starts_with($short, 'THROWS:') && $fine === 'NOTHROW'
);

$guessable = session_token_sign($claims, 'local-dev-only-not-a-secret');
report('cookie signed with the old public secret rejected', session_token_verify($guessable, $secret, $now) === null);

$driverCode = 'require ' . var_export(dirname(__DIR__) . '/config/config.php', true) . '; echo GAD_SESSION_DRIVER;';
$onVercel = run_php($driverCode, ['PATH' => $basePath, 'VERCEL' => '1']);
report('VERCEL=1 defaults to cookie sessions', $onVercel === 'cookie');

$notSet = run_php($driverCode, ['PATH' => $basePath]);
$emptyVar = run_php($driverCode, ['PATH' => $basePath, 'VERCEL' => '']);
report('VERCEL unset or empty defaults to php sessions', $notSet === 'php' && $emptyVar === 'php');

exit($failures === 0 ? 0 : 1);

<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Static check: no MySQL-only SQL outside the driver helpers.
 *
 * Usage: php tests/check_sql_dialect.php [--root <dir>]
 * Scans api/*.php and includes/*.php. Prints "<file>:<line> <reason>" per hit,
 * then "<n> hits". Exit 0 when there are none, 1 otherwise.
 */

const SQL_KEYWORDS = '/\b(SELECT|INSERT|UPDATE|DELETE|REPLACE|WHERE)\b/i';
const DRIVER_FILE = 'includes/db_driver.php';
const BACKUP_FILE = 'api/backup.php';

$root = dirname(__DIR__);
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--root' && isset($args[$i + 1])) {
        $root = rtrim($args[++$i], '/');
    }
}

$files = array_merge(glob($root . '/api/*.php') ?: [], glob($root . '/includes/*.php') ?: []);
sort($files);
if ($files === []) {
    fwrite(STDOUT, "FAIL no files found under {$root}\n");
    exit(1);
}

/** @var list<string> $hits */
$hits = [];

/**
 * Line numbers of the generated MySQL dump text in api/backup.php (download_sql action).
 *
 * @return array<int, true>
 */
function download_sql_lines(string $source): array
{
    $lines = explode("\n", $source);
    $skip = [];
    $inBlock = false;
    foreach ($lines as $idx => $line) {
        if (!$inBlock && str_contains($line, "'download_sql'")) {
            $inBlock = true;
        }
        if ($inBlock) {
            $skip[$idx + 1] = true;
            if (preg_match('/^    }\s*$/', $line) === 1) {
                $inBlock = false;
            }
        }
    }
    return $skip;
}

/**
 * Every PHP string literal as [startLine, text]. Interpolated parts become "$"; escaped double
 * quotes are unescaped so a double-quoted SQL literal looks the same in every string kind.
 *
 * @return list<array{0:int,1:string}>
 */
function string_literals(string $source): array
{
    $out = [];
    $buffer = null;
    $bufferLine = 0;
    $bufferDouble = false;
    $line = 1;
    foreach (token_get_all($source) as $token) {
        if (!is_array($token)) {
            if ($token === '"') {
                if ($buffer === null) {
                    $buffer = '';
                    $bufferLine = $line;
                    $bufferDouble = true;
                } elseif ($bufferDouble) {
                    $out[] = [$bufferLine, $buffer];
                    $buffer = null;
                }
            } elseif ($buffer !== null) {
                $buffer .= '$';
            }
            continue;
        }
        [$id, $text] = $token;
        $line = $token[2];
        if ($buffer === null && $id === T_CONSTANT_ENCAPSED_STRING) {
            $inner = substr($text, 1, -1);
            $inner = $text[0] === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], $inner) : str_replace('\\"', '"', $inner);
            $out[] = [$line, $inner];
        } elseif ($id === T_START_HEREDOC) {
            $buffer = '';
            $bufferLine = $line;
            $bufferDouble = false;
        } elseif ($buffer !== null) {
            if ($id === T_ENCAPSED_AND_WHITESPACE) {
                $buffer .= $bufferDouble ? str_replace('\\"', '"', $text) : $text;
            } elseif ($id === T_END_HEREDOC) {
                $out[] = [$bufferLine, $buffer];
                $buffer = null;
            } else {
                $buffer .= '$';
            }
        }
        $line += substr_count($text, "\n");
    }
    return $out;
}

foreach ($files as $path) {
    $rel = ltrim(substr($path, strlen($root)), '/');
    $source = (string)file_get_contents($path);
    $isDriver = $rel === DRIVER_FILE;
    $dumpLines = $rel === BACKUP_FILE ? download_sql_lines($source) : [];

    foreach (explode("\n", $source) as $idx => $line) {
        $n = $idx + 1;
        if (!$isDriver && !isset($dumpLines[$n])) {
            if (preg_match('/ON\s+DUPLICATE\s+KEY/i', $line) === 1) {
                $hits[] = "{$rel}:{$n} ON DUPLICATE KEY (use db_upsert_clause)";
            }
            if (str_contains($line, 'FOREIGN_KEY_CHECKS')) {
                $hits[] = "{$rel}:{$n} FOREIGN_KEY_CHECKS (use db_fk_checks)";
            }
            if (str_contains($line, 'AUTO_INCREMENT')) {
                $hits[] = "{$rel}:{$n} AUTO_INCREMENT (use db_reset_autoincrement)";
            }
        }
        if (stripos($line, 'CONCAT(') !== false) {
            $hits[] = "{$rel}:{$n} CONCAT( (build the label in PHP)";
        }
        if (!$isDriver && str_contains($line, 'NOW()')) {
            $hits[] = "{$rel}:{$n} NOW() (use db_now_sql)";
        }
    }

    foreach (string_literals($source) as [$startLine, $text]) {
        if (preg_match(SQL_KEYWORDS, $text) !== 1) {
            continue;
        }
        if (preg_match_all('/"[^"$]*"/', $text, $m, PREG_OFFSET_CAPTURE) === 0) {
            continue;
        }
        foreach ($m[0] as [$literal, $offset]) {
            $line = $startLine + substr_count(substr($text, 0, (int)$offset), "\n");
            $hits[] = "{$rel}:{$line} double-quoted SQL literal {$literal} (use single quotes)";
        }
    }
}

$hits = array_values(array_unique($hits));
foreach ($hits as $hit) {
    fwrite(STDOUT, $hit . "\n");
}
fwrite(STDOUT, count($hits) . " hits\n");
exit($hits === [] ? 0 : 1);

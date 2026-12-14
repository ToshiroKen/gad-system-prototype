<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Fails when a real person's name appears anywhere in the app code or demo data.
 *
 * Usage: php tests/check_real_names.php [--root <dir>]
 * Scans every *.php under the root plus data/*.json for the name tokens, case-insensitive.
 * The single allowed hit is the MySQL default line in includes/db_driver.php.
 * Prints "OK 0 unexpected hits", or one "file:line" per unexpected hit. Exit 0 when clean, 1 otherwise.
 * --root points the scan at another folder (used to prove the check can fail).
 */

$root = dirname(__DIR__);
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--root' && isset($args[$i + 1])) {
        $resolved = realpath($args[++$i]);
        if ($resolved === false || !is_dir($resolved)) {
            fwrite(STDOUT, "FAIL --root path not found\n");
            exit(1);
        }
        $root = $resolved;
    }
}

// Built from fragments so this file does not match its own scan.
$tokens = ['tag' . 'le', 'pa' . 'sa', 'mari' . 'tes'];
$allowedFile = 'includes/db_driver.php';
$allowedLine = 'Mari' . 'tes N. Tag' . 'le-Pa' . 'sa, DPA';
$skipDirs = ['.git', 'tmp', 'vendor', 'node_modules', '.vercel'];

$pattern = '/' . implode('|', array_map('preg_quote', $tokens)) . '/i';
$unexpected = [];
$allowedHits = 0;

$walker = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        static function (SplFileInfo $f) use ($skipDirs): bool {
            return !($f->isDir() && in_array($f->getFilename(), $skipDirs, true));
        }
    )
);

foreach ($walker as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $rel = ltrim(substr($file->getPathname(), strlen($root)), '/');
    $ext = strtolower($file->getExtension());
    $isData = $ext === 'json' && str_starts_with($rel, 'data/');
    if ($ext !== 'php' && !$isData) {
        continue;
    }
    $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        fwrite(STDOUT, "FAIL could not read {$rel}\n");
        exit(1);
    }
    foreach ($lines as $n => $line) {
        if (preg_match($pattern, $line) !== 1) {
            continue;
        }
        if ($rel === $allowedFile && str_contains($line, $allowedLine) && $allowedHits === 0) {
            $allowedHits++;
            continue;
        }
        $unexpected[] = $rel . ':' . ($n + 1);
    }
}

if ($unexpected === []) {
    fwrite(STDOUT, "OK 0 unexpected hits\n");
    exit(0);
}
foreach ($unexpected as $hit) {
    fwrite(STDOUT, $hit . "\n");
}
exit(1);

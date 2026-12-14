<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

/**
 * JSON data driver: builds a SQLite database from data/*.json and
 * database/schema.sqlite.sql, once per server instance.
 *
 * The database is a file under the system temp dir (a ':memory:' handle would be
 * rebuilt on every PHP request and lose every write). It is built into a unique
 * temp name under an exclusive lock, then rename()d into place, so concurrent
 * cold requests never see a half-built file.
 */

/** Tables in foreign-key order: parents before children. */
const JSON_DB_TABLES = [
    'users',
    'barangays',
    'departments',
    'gad_categories',
    'gad_subcategories',
    'upload_batches',
    'gad_records',
    'drrm_events',
    'drrm_records',
    'internal_office_records',
    'audit_logs',
];

/** `hidden` values from PRAGMA table_xinfo at or above this are generated columns. */
const JSON_DB_HIDDEN_GENERATED = 2;

function json_db_data_dir(): string
{
    $dir = getenv('GAD_JSON_DATA_DIR');
    return ($dir !== false && $dir !== '') ? rtrim($dir, '/\\') : BASE_PATH . '/data';
}

function json_db_schema_path(): string
{
    return BASE_PATH . '/database/schema.sqlite.sql';
}

/** Cache key over the schema file and every data file: any change builds a new file. */
function json_db_key(string $dataDir): string
{
    $files = glob($dataDir . '/*.json') ?: [];
    sort($files);
    array_unshift($files, json_db_schema_path());

    $parts = [];
    foreach ($files as $file) {
        $size = filesize($file);
        $mtime = filemtime($file);
        if ($size === false || $mtime === false) {
            throw new RuntimeException("Cannot stat {$file}");
        }
        $parts[] = $file . '|' . $size . '|' . $mtime;
    }
    return sha1(implode("\n", $parts));
}

function json_db_open(): PDO
{
    $dataDir = json_db_data_dir();

    if (GAD_JSON_DB_PATH === ':memory:') {
        $pdo = new PDO('sqlite::memory:', null, null, db_pdo_options());
        json_db_populate($pdo, $dataDir);
        return json_db_connect($pdo);
    }

    $path = GAD_JSON_DB_PATH !== ''
        ? GAD_JSON_DB_PATH
        : sys_get_temp_dir() . '/gad-demo-' . json_db_key($dataDir) . '.sqlite';

    if (!is_file($path)) {
        json_db_build_once($path, $dataDir);
    }

    return json_db_connect(new PDO('sqlite:' . $path, null, null, db_pdo_options()));
}

function json_db_connect(PDO $pdo): PDO
{
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    // Interim: api/auth.php still calls MySQL NOW() until the SQL port replaces it with db_now_sql().
    $pdo->sqliteCreateFunction('NOW', static fn (): string => gmdate('Y-m-d H:i:s', time() + 8 * 3600), 0);
    return $pdo;
}

/** Builds $path under an exclusive lock unless another request already did. */
function json_db_build_once(string $path, string $dataDir): void
{
    if (!is_dir(dirname($path)) || !is_writable(dirname($path))) {
        throw new RuntimeException('Cannot write the JSON database to ' . dirname($path));
    }

    $lock = fopen($path . '.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException("Cannot open lock file {$path}.lock");
    }

    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException("Cannot lock {$path}.lock");
        }
        if (is_file($path)) {
            return;
        }

        $started = microtime(true);
        $temp = $path . '.' . getmypid() . '-' . bin2hex(random_bytes(6)) . '.tmp';
        try {
            $rows = json_db_build($temp, $dataDir);
            if (!rename($temp, $path)) {
                throw new RuntimeException("Cannot move {$temp} to {$path}");
            }
            error_log(sprintf(
                '[gad-json-db] built %s in %d ms (%d rows)',
                basename($path),
                (int)round((microtime(true) - $started) * 1000),
                $rows
            ));
        } catch (Throwable $e) {
            if (is_file($temp)) {
                unlink($temp);
            }
            throw $e;
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/**
 * Creates a new SQLite database at $targetPath from the schema and the JSON files.
 *
 * @return int rows inserted
 */
function json_db_build(string $targetPath, string $dataDir): int
{
    $pdo = new PDO('sqlite:' . $targetPath, null, null, db_pdo_options());
    $rows = json_db_populate($pdo, $dataDir);
    $pdo = null;
    return $rows;
}

/**
 * Loads schema and data into an empty database in one transaction.
 *
 * @return int rows inserted
 */
function json_db_populate(PDO $pdo, string $dataDir): int
{
    $schemaPath = json_db_schema_path();
    $schema = file_get_contents($schemaPath);
    if ($schema === false) {
        throw new RuntimeException("Cannot read {$schemaPath}");
    }

    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->exec('PRAGMA synchronous = OFF');
    $pdo->beginTransaction();
    try {
        $pdo->exec($schema);
        $total = 0;
        foreach (JSON_DB_TABLES as $table) {
            $total += json_db_load_table($pdo, $table, $dataDir . '/' . $table . '.json');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    $violations = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
    if ($violations !== []) {
        $tables = array_unique(array_column($violations, 'table'));
        throw new RuntimeException('Foreign key violations in JSON data for: ' . implode(', ', $tables));
    }

    return $total;
}

/** @return int rows inserted */
function json_db_load_table(PDO $pdo, string $table, string $file): int
{
    $rows = json_db_read_rows($file);
    if ($rows === []) {
        return 0;
    }

    $insertable = [];
    foreach ($pdo->query("PRAGMA table_xinfo({$table})")->fetchAll() as $column) {
        $insertable[$column['name']] = (int)$column['hidden'] < JSON_DB_HIDDEN_GENERATED;
    }

    $statements = [];
    foreach ($rows as $index => $row) {
        $columns = [];
        foreach (array_keys($row) as $key) {
            if (!array_key_exists($key, $insertable)) {
                throw new RuntimeException(basename($file) . " row {$index}: unknown column '{$key}' for table {$table}");
            }
            if ($insertable[$key]) {
                $columns[] = $key;
            }
        }

        $signature = implode(',', $columns);
        if (!isset($statements[$signature])) {
            $statements[$signature] = $pdo->prepare(sprintf(
                'INSERT INTO %s (%s) VALUES (%s)',
                $table,
                implode(', ', $columns),
                implode(', ', array_fill(0, count($columns), '?'))
            ));
        }

        $position = 1;
        foreach ($columns as $column) {
            $statements[$signature]->bindValue($position++, ...json_db_bind_args(basename($file), $index, $column, $row[$column]));
        }
        try {
            $statements[$signature]->execute();
        } catch (PDOException $e) {
            throw new RuntimeException(basename($file) . " row {$index}: " . $e->getMessage(), 0, $e);
        }
    }

    return count($rows);
}

/** @return array{0: mixed, 1: int} value and PDO param type */
function json_db_bind_args(string $file, int $index, string $column, mixed $value): array
{
    return match (true) {
        $value === null => [null, PDO::PARAM_NULL],
        is_bool($value) => [(int)$value, PDO::PARAM_INT],
        is_int($value) => [$value, PDO::PARAM_INT],
        is_float($value), is_string($value) => [(string)$value, PDO::PARAM_STR],
        default => throw new RuntimeException("{$file} row {$index}: column '{$column}' must be a scalar or null"),
    };
}

/** @return list<array<string, mixed>> */
function json_db_read_rows(string $file): array
{
    if (!is_file($file)) {
        throw new RuntimeException('Missing data file ' . basename($file) . " in {$file}");
    }
    $raw = file_get_contents($file);
    if ($raw === false) {
        throw new RuntimeException('Cannot read data file ' . basename($file));
    }

    try {
        $rows = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('Malformed JSON in ' . basename($file) . ': ' . $e->getMessage(), 0, $e);
    }

    if (!is_array($rows) || !array_is_list($rows)) {
        throw new RuntimeException(basename($file) . ' must be a JSON array of row objects');
    }
    foreach ($rows as $index => $row) {
        if (!is_array($row) || ($row !== [] && array_is_list($row))) {
            throw new RuntimeException(basename($file) . " row {$index} must be a JSON object");
        }
    }

    return $rows;
}

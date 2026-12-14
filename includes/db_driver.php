<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';

/**
 * Data driver helpers: the one place that knows which engine is active and
 * where MySQL and SQLite SQL differ.
 */

const DEMO_LOCK_LABEL = 'Disabled in the demo';

function db_driver(): string
{
    if (GAD_DATA_DRIVER !== 'json' && GAD_DATA_DRIVER !== 'mysql') {
        throw new RuntimeException("GAD_DATA_DRIVER must be 'json' or 'mysql', got '" . GAD_DATA_DRIVER . "'");
    }
    return GAD_DATA_DRIVER;
}

function db_label(): string
{
    return db_driver() === 'json' ? 'SQLite demo data (JSON)' : 'MySQL repository';
}

/** Text of the "Noted by" signature line on printed reports. Reads the driver name only, never the database. */
function report_noted_by(): string
{
    return db_driver() === 'json'
        ? 'Maria L. Santos, GAD Focal Person (sample)'
        : 'Marites N. Tagle-Pasa, DPA';
}

/** True on the public sample-data site: the json driver turns off account and bulk-data changes. */
function demo_locked(): bool
{
    return db_driver() === 'json';
}

/** Ends the request with HTTP 403 when the demo lock is on; returns on the MySQL path. */
function demo_lock_refuse(): void
{
    if (demo_locked()) {
        json_error(
            DEMO_LOCK_LABEL . ': user management and sample-data cleanup or restore are turned off on the public sample-data site.',
            403,
            ['demo_locked' => true]
        );
    }
}

function db_identifier(string $name): string
{
    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1) {
        throw new InvalidArgumentException("Invalid SQL identifier '{$name}'");
    }
    return $name;
}

/**
 * Upsert tail for an INSERT: MySQL ON DUPLICATE KEY UPDATE, SQLite ON CONFLICT DO UPDATE.
 *
 * @param string[] $conflictCols columns of the unique key (used by SQLite only)
 * @param string[] $updateCols   columns to overwrite from the incoming row
 */
function db_upsert_clause(array $conflictCols, array $updateCols): string
{
    if ($updateCols === []) {
        throw new InvalidArgumentException('db_upsert_clause needs at least one column to update');
    }
    $update = array_map('db_identifier', $updateCols);

    if (db_driver() === 'mysql') {
        $assignments = array_map(static fn (string $c): string => "`{$c}` = VALUES(`{$c}`)", $update);
        return ' ON DUPLICATE KEY UPDATE ' . implode(', ', $assignments);
    }

    if ($conflictCols === []) {
        throw new InvalidArgumentException('db_upsert_clause needs the unique key columns on the json driver');
    }
    $conflict = implode(', ', array_map('db_identifier', $conflictCols));
    $assignments = array_map(static fn (string $c): string => "{$c} = excluded.{$c}", $update);
    return " ON CONFLICT({$conflict}) DO UPDATE SET " . implode(', ', $assignments);
}

/**
 * SQL fragment for "now". MySQL keeps its own NOW(); SQLite has no NOW() and
 * stores Manila time (UTC+8, no DST) to match its column defaults.
 */
function db_now_sql(): string
{
    return db_driver() === 'mysql' ? 'NOW()' : "datetime('now','+8 hours')";
}

/** Turns foreign key enforcement on or off. Call outside a transaction. */
function db_fk_checks(PDO $pdo, bool $on): void
{
    if (db_driver() === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = ' . ($on ? '1' : '0'));
        return;
    }
    $pdo->exec('PRAGMA foreign_keys = ' . ($on ? 'ON' : 'OFF'));
}

/** Restarts ids after a full delete. SQLite does it by itself (INTEGER PRIMARY KEY without AUTOINCREMENT). */
function db_reset_autoincrement(PDO $pdo, string $table): void
{
    if (db_driver() === 'mysql') {
        $pdo->exec('ALTER TABLE `' . db_identifier($table) . '` AUTO_INCREMENT = 1');
    }
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/db_driver.php';
require_once __DIR__ . '/../includes/json_db.php';

/**
 * PDO options shared by both drivers, so rows come back as associative arrays on MySQL and SQLite alike.
 */
function db_pdo_options(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
}

/**
 * Returns a singleton PDO connection: MySQL, or SQLite built from data/*.json.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        if (db_driver() === 'json') {
            $pdo = json_db_open();
            return $pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASS, db_pdo_options());
        return $pdo;
    } catch (Throwable $e) {
        http_response_code(500);
        $json = GAD_DATA_DRIVER === 'json';
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => $json
                    ? 'Database connection failed. The JSON sample data could not be loaded (driver: json).'
                    : 'Database connection failed. Please verify MySQL is running and database/schema.sql & database/seed.sql are imported (driver: mysql).',
                'detail' => $e->getMessage(),
            ]);
            exit;
        }
        die('Database connection error (driver: ' . htmlspecialchars(GAD_DATA_DRIVER, ENT_QUOTES, 'UTF-8') . '): ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}

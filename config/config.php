<?php
declare(strict_types=1);

/**
 * Application Configuration
 * City Government of Legazpi - GAD Data Repository and Reporting System
 */

define('APP_NAME', 'Legazpi GAD Data Repository & Reporting System');
define('APP_SHORT_NAME', 'Legazpi GAD System');
define('APP_CLIENT', 'City Government of Legazpi — Gender and Development (GAD) Section');
define('APP_VERSION', '1.0.0-prototype');
define('APP_LOGO_PATH', 'assets/img/legazpi-seal-placeholder.svg');

// Database settings (override via environment variables if deployed)
define('DB_HOST', getenv('GAD_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('GAD_DB_PORT') ?: '3306');
define('DB_NAME', getenv('GAD_DB_NAME') ?: 'legazpi_gad_db');
define('DB_USER', getenv('GAD_DB_USER') ?: 'root');
define('DB_PASS', getenv('GAD_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Data driver: 'json' builds a SQLite database from data/*.json; 'mysql' uses the settings above.
// Default is json only on Vercel; everywhere else MySQL, so existing team setups are unchanged.
define('GAD_DATA_DRIVER', strtolower(trim((string)(getenv('GAD_DATA_DRIVER') ?: ((string)getenv('VERCEL') !== '' ? 'json' : 'mysql')))));
// Optional SQLite file for the json driver; ':memory:' keeps it in this request only.
define('GAD_JSON_DB_PATH', (string)(getenv('GAD_JSON_DB_PATH') ?: ''));

// Session driver: 'cookie' keeps login state in HMAC-signed cookies (shared by serverless instances),
// 'php' uses PHP file sessions. Default is cookie only on Vercel, whatever the data driver is.
define('GAD_SESSION_DRIVER', strtolower(trim((string)(getenv('GAD_SESSION_DRIVER') ?: ((string)getenv('VERCEL') !== '' ? 'cookie' : 'php')))));
// HMAC secret for cookie sessions (at least 32 characters). There is no built-in fallback.
define('GAD_SESSION_SECRET', (string)(getenv('GAD_SESSION_SECRET') ?: ''));

// Security & Session settings
define('SESSION_NAME', 'LEGAZPI_GAD_SESS');
define('SESSION_LIFETIME', 7200); // 2 hours
define('MAX_UPLOAD_BYTES', 10 * 1024 * 1024); // 10 MB

// Paths
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_TEMP_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads');
define('BACKUP_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups');

date_default_timezone_set('Asia/Manila');

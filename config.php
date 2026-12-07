<?php
$localConfigPath = __DIR__ . '/config.local.php';

if (!is_file($localConfigPath)) {
    http_response_code(500);
    error_log('Configuration file config.local.php is missing. Copy config.sample.php to config.local.php.');
    exit('The application is not configured correctly. Please contact the site administrator.');
}

require $localConfigPath;

ini_set('log_errors', '1');
error_reporting(E_ALL);

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
} else {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
}

try {
    $dbPort = defined('DB_PORT') ? (int) DB_PORT : 3306;

    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . $dbPort . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Something went wrong connecting to the database. Please try again later.');
}

$conn = $pdo;

require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
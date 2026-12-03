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
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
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

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_customer_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: custlogin.php?redirect=order');
        exit;
    }
}

function require_admin_login(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

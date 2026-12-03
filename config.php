<?php
/**
 * config.php
 * Shared database connection + session bootstrap.
 * Every protected/processing PHP file should start with:
 *   require __DIR__ . '/config.php';
 */

// --- EDIT THESE FOUR LINES with your actual hosting DB details ---
$DB_HOST = '127.0.0.1:3307';
$DB_NAME = 'beedsberry_db';
$DB_USER = 'root';
$DB_PASS = '';
// -------------------------------------------------------------

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Don't leak DB details to visitors.
    http_response_code(500);
    die('Something went wrong connecting to the database. Please try again later.');
}

// One session for the whole site. Every page that needs to know
// "who is logged in" should call session_start() via this file.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Call this at the top of any page/handler that CUSTOMERS must be
 * logged in to reach (order.php, process_order.php, shop.php, etc).
 */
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

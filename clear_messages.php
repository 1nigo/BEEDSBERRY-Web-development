<?php
require __DIR__ . '/config.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$pdo->exec('DELETE FROM messages');

header('Location: dashboard.php');
exit;

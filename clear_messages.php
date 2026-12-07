<?php
require __DIR__ . '/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_csrf();

$pdo->exec('DELETE FROM messages');

header('Location: dashboard.php');
exit;

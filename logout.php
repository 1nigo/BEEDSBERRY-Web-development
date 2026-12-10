
<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

require_csrf();

$portal = $_POST['portal'] ?? 'customer';

if (!in_array($portal, ['admin', 'customer'], true)) {
    http_response_code(400);
    exit('Invalid logout request.');
}

if ($portal === 'admin' && empty($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Unauthorized.');
}

if ($portal === 'customer' && empty($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Unauthorized.');
}

auth_destroy_session();

if ($portal === 'admin') {
    header('Location: custlogin.php');
} else {
    header('Location: beedsberryHome.php');
}

exit;

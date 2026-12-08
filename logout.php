<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_csrf();

<<<<<<< HEAD
header('Location: ' . ($wasAdmin ? 'login.php' : 'beedsberryHome.php'));
exit;
=======
$loginPage = auth_login_page();

auth_destroy_session();

header('Location: ' . $loginPage);
exit;
>>>>>>> Gege

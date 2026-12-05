<?php
require __DIR__ . '/config.php';

$loginPage = auth_login_page();

auth_destroy_session();

header('Location: ' . $loginPage);
exit;

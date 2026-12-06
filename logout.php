<?php
require __DIR__ . '/config.php';

$wasAdmin = !empty($_SESSION['admin_id']);

$_SESSION = [];
session_destroy();

header('Location: ' . ($wasAdmin ? 'login.php' : 'beedsberryHome.php'));
exit;

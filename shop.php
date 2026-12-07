<?php
require __DIR__.'/config.php';
if (empty($_SESSION['user_id'])) { header('Location: custlogin.php'); exit; }
header('Location: products.php');
exit;

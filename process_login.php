<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: custlogin.php');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    header('Location: custlogin.php?error=invalid');
    exit;
}

$stmt = $pdo->prepare('SELECT id, first_name, password_hash, is_active FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    header('Location: custlogin.php?error=invalid');
    exit;
}

if ((int)$user['is_active'] !== 1) {
    header('Location: custlogin.php?error=inactive');
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']    = $user['id'];
$_SESSION['first_name'] = $user['first_name'];

$redirect = $_POST['redirect'] ?? '';
if ($redirect === 'order') {
    header('Location: order.php');
} else {
    header('Location: shop.php');
}
exit;

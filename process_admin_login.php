<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    header('Location: login.php?error=invalid');
    exit;
}

$stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE email = ?');
$stmt->execute([$email]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password_hash'])) {
    header('Location: login.php?error=invalid');
    exit;
}

session_regenerate_id(true);

$_SESSION['admin_id']       = $admin['id'];
$_SESSION['admin_username'] = $admin['username'];

header('Location: admin/index.php');
exit;

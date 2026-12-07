<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_csrf();

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    header('Location: login.php?error=invalid');
    exit;
}

$identifier = strtolower($email);

$remaining = auth_lock_seconds_remaining($pdo, 'admin', $identifier);
if ($remaining > 0) {
    auth_flash_set(auth_lockout_message($remaining));
    header('Location: login.php?error=locked');
    exit;
}

$stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE email = ?');
$stmt->execute([$email]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password_hash'])) {
    $remaining = auth_record_failed_login($pdo, 'admin', $identifier);
    if ($remaining > 0) {
        auth_flash_set(auth_lockout_message($remaining));
        header('Location: login.php?error=locked');
    } else {
        header('Location: login.php?error=invalid');
    }
    exit;
}

auth_clear_failed_logins($pdo, 'admin', $identifier);
auth_login_admin($admin);

header('Location: dashboard.php');
exit;

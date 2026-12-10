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
    header('Location: custlogin.php?error=invalid');
    exit;
}

$identifier = strtolower($email);

$adminStmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE email = ?');
$adminStmt->execute([$email]);
$admin = $adminStmt->fetch();

if ($admin) {
    $remaining = auth_lock_seconds_remaining($pdo, 'admin', $identifier);
    if ($remaining > 0) {
        auth_flash_set(auth_lockout_message($remaining));
        header('Location: custlogin.php?error=locked');
        exit;
    }

    if (!password_verify($password, $admin['password_hash'])) {
        $remaining = auth_record_failed_login($pdo, 'admin', $identifier);
        if ($remaining > 0) {
            auth_flash_set(auth_lockout_message($remaining));
            header('Location: custlogin.php?error=locked');
        } else {
            header('Location: custlogin.php?error=invalid');
        }
        exit;
    }

    auth_clear_failed_logins($pdo, 'admin', $identifier);
    auth_login_admin($admin);

    header('Location: admin/index.php');
    exit;
}

$remaining = auth_lock_seconds_remaining($pdo, 'customer', $identifier);
if ($remaining > 0) {
    auth_flash_set(auth_lockout_message($remaining));
    header('Location: custlogin.php?error=locked');
    exit;
}

$stmt = $pdo->prepare('SELECT id, first_name, password_hash, is_active FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    $remaining = auth_record_failed_login($pdo, 'customer', $identifier);
    if ($remaining > 0) {
        auth_flash_set(auth_lockout_message($remaining));
        header('Location: custlogin.php?error=locked');
    } else {
        header('Location: custlogin.php?error=invalid');
    }
    exit;
}

if (isset($user['is_active']) && (int)$user['is_active'] !== 1) {
    header('Location: custlogin.php?error=inactive');
    exit;
}

auth_clear_failed_logins($pdo, 'customer', $identifier);
auth_login_customer($user);

$redirect = $_POST['redirect'] ?? '';
if ($redirect === 'order') {
    header('Location: order.php');
} else {
    header('Location: products.php');
}
exit;

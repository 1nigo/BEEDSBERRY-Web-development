<?php
require __DIR__ . '/config.php';
require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php?view=password');
    exit;
}

require_csrf();

$s = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
$s->execute([(int)$_SESSION['user_id']]);
$u = $s->fetch();

$n = (string)($_POST['new_password'] ?? '');
$c = (string)($_POST['confirm_password'] ?? '');

if (
    !$u ||
    !password_verify((string)($_POST['current_password'] ?? ''), (string)$u['password_hash']) ||
    $n !== $c ||
    validate_password_strength($n) !== []
) {
    header('Location: profile.php?view=password&error=password');
    exit;
}

$upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
$upd->execute([password_hash($n, PASSWORD_DEFAULT), (int)$_SESSION['user_id']]);

header('Location: profile.php?view=password&saved=password');
exit;

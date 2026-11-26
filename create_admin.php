<?php
require __DIR__ . '/config.php';

// $SETUP_KEY = ''; 

$key      = $_GET['key'] ?? '';
$username = trim($_GET['username'] ?? '');
$email    = trim($_GET['email'] ?? '');
$password = $_GET['password'] ?? '';

if ($key !== $SETUP_KEY || $key === 'change-this-before-using-me') {
    http_response_code(403);
    die('Set a private $SETUP_KEY in create_admin.php first, then pass it as ?key=...');
}

if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    die('Usage: create_admin.php?key=...&username=...&email=...&password=... (password must be 6+ characters)');
}

$stmt = $pdo->prepare('SELECT id FROM admins WHERE email = ? OR username = ?');
$stmt->execute([$email, $username]);
if ($stmt->fetch()) {
    die('An admin with that email or username already exists.');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO admins (username, email, password_hash) VALUES (?, ?, ?)');
$stmt->execute([$username, $email, $hash]);

echo 'Admin created! You can now log in at login.php. Please delete create_admin.php now.';

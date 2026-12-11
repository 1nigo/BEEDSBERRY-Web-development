<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: custsignup.php');
    exit;
}

require_csrf();

$firstName = trim($_POST['firstName'] ?? '');
$lastName  = trim($_POST['lastName'] ?? '');
$email     = trim($_POST['email'] ?? '');
$password  = $_POST['password'] ?? '';
$confirm   = $_POST['confirmPassword'] ?? '';

$errors = [];
$namePattern = "/^\\p{L}[\\p{L} .'\\-]*$/u"; // letters, spaces, hyphen, apostrophe, period
if ($firstName === '' || mb_strlen($firstName) > 100 || !preg_match($namePattern, $firstName)) $errors[] = 'firstName';
if ($lastName === ''  || mb_strlen($lastName) > 100  || !preg_match($namePattern, $lastName))  $errors[] = 'lastName';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'email';
if ($password !== $confirm) $errors[] = 'confirmPassword';

if (!empty($errors)) {
    header('Location: custsignup.php?error=invalid');
    exit;
}

if (validate_password_strength($password) !== []) {
    header('Location: custsignup.php?error=weak');
    exit;
}

// An email already used by an admin cannot be registered as a customer.
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? UNION SELECT id FROM admins WHERE email = ?');
$stmt->execute([$email, $email]);
if ($stmt->fetch()) {
    header('Location: custsignup.php?error=exists');
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    'INSERT INTO users (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$firstName, $lastName, $email, $hash]);

header('Location: custlogin.php?signup=success');
exit;

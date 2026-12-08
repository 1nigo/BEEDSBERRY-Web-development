<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.php');
    exit;
}

require_csrf();

$firstName = trim($_POST['firstName'] ?? '');
$lastName  = trim($_POST['lastName'] ?? '');
$email     = trim($_POST['email'] ?? '');
$concern   = $_POST['concern'] ?? '';
$message   = trim($_POST['message'] ?? '');

$allowedConcerns = ['Product Inquiry', 'Custom Order', 'Bulk Order', 'Complaint', 'Other'];
$errors = [];

if ($firstName === '')                              $errors[] = 'firstName';
if ($lastName === '')                                $errors[] = 'lastName';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $errors[] = 'email';
if (!in_array($concern, $allowedConcerns, true))     $errors[] = 'concern';
if ($message === '')                                 $errors[] = 'message';

if (!empty($errors)) {
    header('Location: contact.php?error=invalid');
    exit;
}

$stmt = $pdo->prepare(
    'INSERT INTO messages (first_name, last_name, email, concern, message) VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([$firstName, $lastName, $email, $concern, $message]);

$_SESSION['flash_contact'] = [
    'name'  => $firstName,
    'email' => $email,
];

header('Location: contact.php');
exit;

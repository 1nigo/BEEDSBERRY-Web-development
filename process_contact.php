<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.php');
    exit;
}

// Length limits (match the messages table columns; the message cap keeps spam/abuse out).
const MAX_NAME    = 100;
const MAX_EMAIL   = 255;
const MAX_MESSAGE = 2000;

/** Read a POST field as a trimmed string; arrays/missing values become ''. */
function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

$firstName = post_str('firstName');
$lastName  = post_str('lastName');
$email     = post_str('email');
$concern   = post_str('concern');
$message   = post_str('message');

// Honeypot: real visitors never see or fill the "website" field; bots usually do.
// Pretend it worked so the bot gets no signal, but store nothing.
if (post_str('website') !== '') {
    $_SESSION['flash_contact'] = ['name' => $firstName !== '' ? mb_substr($firstName, 0, MAX_NAME) : 'friend', 'email' => mb_substr($email, 0, MAX_EMAIL)];
    header('Location: contact.php');
    exit;
}

$allowedConcerns = ['Product Inquiry', 'Custom Order', 'Bulk Order', 'Complaint', 'Other'];
$errors = [];

if ($firstName === '')                              $errors[] = 'firstName';
if ($lastName === '')                               $errors[] = 'lastName';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))     $errors[] = 'email';
if (!in_array($concern, $allowedConcerns, true))    $errors[] = 'concern';
if ($message === '')                                $errors[] = 'message';

if (!empty($errors)) {
    header('Location: contact.php?error=invalid');
    exit;
}

if (mb_strlen($firstName) > MAX_NAME || mb_strlen($lastName) > MAX_NAME
    || mb_strlen($email) > MAX_EMAIL || mb_strlen($message) > MAX_MESSAGE) {
    header('Location: contact.php?error=toolong');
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

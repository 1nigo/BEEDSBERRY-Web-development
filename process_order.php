<?php
require __DIR__ . '/config.php';
require_customer();
require __DIR__ . '/includes/pricing.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_csrf();

$userId  = (int)$_SESSION['user_id'];
$series  = trim((string)($_POST['series'] ?? ''));
$layers  = filter_var($_POST['layers'] ?? '', FILTER_VALIDATE_INT);
$beads   = trim((string)($_POST['beads'] ?? ''));
$theme   = trim((string)($_POST['theme'] ?? ''));
$letters = trim((string)($_POST['letters'] ?? ''));
$contact = trim((string)($_POST['contact_number'] ?? ''));
$address = trim((string)($_POST['delivery_address'] ?? ''));
$payment = trim((string)($_POST['payment_method'] ?? ''));

$dbSeries = [];
try {
    $sRows = $pdo->query('SELECT DISTINCT series FROM products WHERE is_active = 1 AND series IS NOT NULL AND series <> ""')->fetchAll();
    foreach ($sRows as $r) {
        $dbSeries[] = (string)$r['series'];
    }
} catch (Throwable $e) {
    $dbSeries = [];
}
$allowedSeries = !empty($dbSeries) ? $dbSeries : ['Pink', 'Purple', 'Blue', 'Custom'];

$dbBeads = [];
try {
    $bRows = $pdo->query('SELECT name FROM bead_types WHERE is_active = 1')->fetchAll();
    foreach ($bRows as $r) {
        $dbBeads[] = (string)$r['name'];
    }
} catch (Throwable $e) {
    $dbBeads = [];
}
$allowedBeads = !empty($dbBeads) ? $dbBeads : ['Glass', 'Metal', 'Acrylic', 'Gemstone'];

$errors = [];
if (!in_array($series, $allowedSeries, true)) {
    $errors[] = 'Please select a valid series.';
}
if ($layers === false || $layers < 3 || $layers > 12) {
    $errors[] = 'Number of layers must be between 3 and 12.';
}
if (!in_array($beads, $allowedBeads, true)) {
    $errors[] = 'Please select a valid bead type.';
}
if ($series === 'Custom' && $theme === '') {
    $errors[] = 'Custom theme / design notes are required for the Custom series.';
}
if (mb_strlen($theme) > 255) {
    $errors[] = 'Custom theme / design notes must be 255 characters or fewer.';
}
if (preg_match_all('/./us', $letters) > 20) {
    $errors[] = 'Letters can contain up to 20 characters.';
}
if (!preg_match('/^[A-Za-z ]*$/', $letters)) {
    $errors[] = 'Letters can only contain A–Z and spaces.';
}
if (!preg_match('/^09\d{9}$/', preg_replace('/[\s-]/', '', $contact))) {
    $errors[] = 'Please enter a valid 11-digit Philippine mobile number starting with 09.';
}
if (mb_strlen($address) < 8 || mb_strlen($address) > 1000) {
    $errors[] = 'Delivery address must be between 8 and 1,000 characters.';
}
if (!in_array($payment, ['GCash', 'Cash on Delivery', 'Bank Transfer'], true)) {
    $errors[] = 'Please select a valid payment method.';
}

if (!empty($errors)) {
    $_SESSION['order_errors'] = $errors;
    header('Location: order.php?series=' . urlencode($series !== '' ? $series : $allowedSeries[0]) . '&error=invalid');
    exit;
}

$total = calculate_price($pdo, $series, (int)$layers, $beads, $letters);
if ($total <= 0) {
    header('Location: order.php?series=' . urlencode($series) . '&error=price');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO orders (user_id, total, status, contact_number, delivery_address, payment_method) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $total, 'pending', $contact, $address, $payment]);
    $orderId = $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, series, layers, bead_type, theme_notes, letters_text, unit_price)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$orderId, $series, (int)$layers, $beads, $theme, $letters, $total]);

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: order.php?series=' . urlencode($series) . '&error=server');
    exit;
}

header('Location: order-success.php?order=' . $orderId);
exit;

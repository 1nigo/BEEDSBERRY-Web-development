<?php
require __DIR__ . '/config.php';
require_customer_login();
require __DIR__ . '/includes/pricing.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: order.php');
    exit;
}

$userId       = (int)$_SESSION['user_id'];
$series       = strtolower(trim($_POST['series'] ?? ''));
$layers       = filter_var($_POST['layers'] ?? '', FILTER_VALIDATE_INT);
$beads        = trim($_POST['beads'] ?? '');
$theme        = trim($_POST['theme'] ?? '');
$wantsLetters = ($_POST['letterChoice'] ?? 'no') === 'yes';
$letters      = $wantsLetters ? trim($_POST['letters'] ?? '') : '';
$contact      = preg_replace('/[\s-]+/', '', trim($_POST['contact_number'] ?? ''));
$address      = trim($_POST['delivery_address'] ?? '');
$payment      = trim($_POST['payment_method'] ?? '');

$sStmt = $pdo->prepare('SELECT * FROM series WHERE slug = ? AND is_active = 1 LIMIT 1');
$sStmt->execute([$series]);
$seriesRow = $sStmt->fetch();

$bStmt = $pdo->prepare('SELECT * FROM bead_types WHERE name = ? AND is_active = 1 LIMIT 1');
$bStmt->execute([$beads]);
$beadRow = $bStmt->fetch();

$errors = [];
if (!$seriesRow) {
    $errors[] = 'Please select a valid series.';
}
if ($layers === false || $layers < 3 || $layers > 12) {
    $errors[] = 'Number of layers must be between 3 and 12.';
}
if (!$beadRow) {
    $errors[] = 'Please select a valid bead type.';
}
if ($seriesRow && (int)$seriesRow['requires_theme'] === 1 && $theme === '') {
    $errors[] = 'Theme / color combo is required for the Custom series.';
}
if (mb_strlen($theme) > 300) {
    $errors[] = 'Theme / color combo must be 300 characters or fewer.';
}
if ($wantsLetters) {
    if ($letters === '') {
        $errors[] = 'Please enter the letters you want added.';
    } elseif (mb_strlen($letters) > 20) {
        $errors[] = 'Letters cannot exceed 20 characters.';
    }
}
if (!preg_match('/^(09|\+639)\d{9}$/', $contact)) {
    $errors[] = 'Please enter a valid Philippine mobile number (e.g. 09171234567).';
}
if (mb_strlen($address) < 10 || mb_strlen($address) > 500) {
    $errors[] = 'Delivery address must be between 10 and 500 characters.';
}
if (!in_array($payment, ['GCash', 'Maya', 'COD'], true)) {
    $errors[] = 'Please select a valid payment method (GCash, Maya, or COD).';
}

if (!empty($errors)) {
    $_SESSION['order_errors'] = $errors;
    $_SESSION['order_old']    = $_POST;
    header('Location: order.php?series=' . urlencode($series ?: 'pink'));
    exit;
}

$total = calculate_price($pdo, $series, $layers, $beads, $letters);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO orders (user_id, contact_number, delivery_address, payment_method, total, status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $contact, $address, $payment, $total, 'pending']);
    $orderId = $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, series, layers, bead_type, theme_notes, letters_text, unit_price)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$orderId, $seriesRow['name'], $layers, $beads, $theme ?: null, $letters ?: null, $total]);

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['order_errors'] = ['Something went wrong saving your order. Please try again.'];
    $_SESSION['order_old']    = $_POST;
    header('Location: order.php?series=' . urlencode($series));
    exit;
}

header('Location: order-success.php?order=' . $orderId);
exit;
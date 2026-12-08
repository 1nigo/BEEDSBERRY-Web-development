<?php
require __DIR__ . '/config.php';
require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_csrf();

$userId  = $_SESSION['user_id']; 
$series  = $_POST['series'] ?? '';
$layers  = (int)($_POST['layers'] ?? 0);
$beads   = $_POST['beads'] ?? '';
$theme   = trim($_POST['theme'] ?? '');
$letters = trim($_POST['letters'] ?? '');
$wantsLetters = ($letters !== '');
$contact = trim($_POST['contact_number'] ?? '');
$address = trim($_POST['delivery_address'] ?? '');
$payment = trim($_POST['payment_method'] ?? '');


$allowedSeries = ['Pink', 'Purple', 'Blue', 'Custom'];
$allowedBeads  = ['Glass', 'Metal', 'Acrylic', 'Gemstone'];
$errors = [];

if (!in_array($series, $allowedSeries, true)) $errors[] = 'series';
if ($layers < 3 || $layers > 12)               $errors[] = 'layers';
if (!in_array($beads, $allowedBeads, true))    $errors[] = 'beads';
if ($series === 'Custom' && $theme === '')      $errors[] = 'theme';
if (preg_match_all('/./us', $letters) > 20)  $errors[] = 'letters';
if (!preg_match('/^09\d{9}$/', preg_replace('/[\s-]/', '', $contact))) $errors[] = 'contact';
if (mb_strlen($address) < 8) $errors[] = 'address';
if (!in_array($payment, ['GCash','Cash on Delivery','Bank Transfer'], true)) $errors[] = 'payment';

if (!empty($errors)) {
    header('Location: order.php?series=' . urlencode($series) . '&error=invalid');
    exit;
}

$priceQuery = $pdo->prepare('SELECT MIN(price) FROM products WHERE series = ? AND is_active = 1');
$priceQuery->execute([$series]);
$storedPrice = $priceQuery->fetchColumn();
if ($storedPrice === false || $storedPrice === null) {
    header('Location: order.php?series=' . urlencode($series) . '&error=price');
    exit;
}
$base = (float)$storedPrice;
$letterCount = preg_match_all('/./us', $letters);
$layerFee = 10.00; // Server-side pricing rule also rendered to order.js by order.php.
$letterFee = 0.25;
$customization = max(0, $layers - 3) * $layerFee + (max(0, $letterCount) * $letterFee);
$total = $base + $customization;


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
    $stmt->execute([$orderId, $series, $layers, $beads, $theme, $letters, $total]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: order.php?series=' . urlencode($series) . '&error=server');
    exit;
}

header('Location: order-success.php?order=' . $orderId);
exit;

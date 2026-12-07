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
$wantsLetters = ($_POST['letterChoice'] ?? 'no') === 'yes';
$letters = $wantsLetters ? trim($_POST['letters'] ?? '') : '';


$allowedSeries = ['Pink', 'Purple', 'Blue', 'Custom'];
$allowedBeads  = ['Glass', 'Metal', 'Acrylic', 'Gemstone'];
$errors = [];

if (!in_array($series, $allowedSeries, true)) $errors[] = 'series';
if ($layers < 3 || $layers > 12)               $errors[] = 'layers';
if (!in_array($beads, $allowedBeads, true))    $errors[] = 'beads';
if ($theme === '')                             $errors[] = 'theme';
if ($wantsLetters && $letters === '')          $errors[] = 'letters';

if (!empty($errors)) {
    header('Location: order.php?series=' . urlencode($series) . '&error=invalid');
    exit;
}

$basePrice = 150.00;
$perLayer  = 25.00;
$beadPricing = [
    'Glass'    => 0,
    'Metal'    => 20,
    'Acrylic'  => 0,
    'Gemstone' => 50,
];
$perLetter = 15.00;

$total = $basePrice + ($layers * $perLayer) + $beadPricing[$beads];
if ($wantsLetters) {
    $total += strlen($letters) * $perLetter;
}


try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO orders (user_id, total, status) VALUES (?, ?, ?)'
    );
    $stmt->execute([$userId, $total, 'pending']);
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

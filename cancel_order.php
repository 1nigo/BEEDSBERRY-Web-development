<?php
require __DIR__ . '/config.php';
require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_csrf();

$userId  = (int)$_SESSION['user_id'];
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header('Location: my-orders.php');
    exit;
}

$stmt = $pdo->prepare(
    'UPDATE orders
     SET status = ?
     WHERE id = ? AND user_id = ? AND status = ?'
);
$stmt->execute(['cancelled', $orderId, $userId, 'pending']);

if ($stmt->rowCount() === 0) {
    header('Location: order-details.php?id=' . $orderId . '&error=not_pending');
    exit;
}

header('Location: my-orders.php?msg=cancelled');
exit;

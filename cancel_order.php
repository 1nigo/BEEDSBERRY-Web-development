<?php
require __DIR__ . '/config.php';
require_customer_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_orders.php');
    exit;
}

$userId  = (int)$_SESSION['user_id'];
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header('Location: my_orders.php');
    exit;
}

$stmt = $pdo->prepare(
    'UPDATE orders
     SET status = ?
     WHERE id = ? AND user_id = ? AND status = ?'
);
$stmt->execute(['cancelled', $orderId, $userId, 'pending']);

if ($stmt->rowCount() === 0) {
    header('Location: order_details.php?id=' . $orderId . '&error=not_pending');
    exit;
}

header('Location: my_orders.php?msg=cancelled');
exit;
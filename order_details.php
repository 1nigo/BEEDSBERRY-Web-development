<?php
require __DIR__ . '/config.php';
require_customer_login();
$activePage = 'account';

$userId  = (int)$_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header('Location: my_orders.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT o.*, oi.series, oi.layers, oi.bead_type, oi.theme_notes, oi.letters_text, oi.unit_price
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.id = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    die('Order not found.');
}

$isPending = ($order['status'] === 'pending');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Order #<?= (int)$order['id'] ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="order-wrap">
    <div class="order-card">
      <h2>Order #<?= (int)$order['id'] ?></h2>
      <p class="order-sub">Status: <strong style="text-transform:capitalize;"><?= htmlspecialchars($order['status']) ?></strong></p>

      <?php if (($_GET['msg'] ?? '') === 'updated'): ?>
        <div style="background:#e8f5e9; color:#2e7d32; padding:10px 14px; border-radius:10px; margin-bottom:14px; text-align:center; font-weight:bold;">
          Order updated and total recalculated.
        </div>
      <?php elseif (($_GET['error'] ?? '') === 'not_pending'): ?>
        <div style="background:#ffe6eb; border:1px solid #b23a4e; color:#b23a4e; padding:10px 14px; border-radius:10px; margin-bottom:14px; text-align:center; font-weight:bold;">
          This order is no longer pending and cannot be modified or cancelled.
        </div>
      <?php endif; ?>

      <div style="line-height:1.85; margin:14px 0;">
        <p><strong>Series:</strong> <?= htmlspecialchars($order['series'] ?? '-') ?></p>
        <p><strong>Layers:</strong> <?= (int)($order['layers'] ?? 0) ?></p>
        <p><strong>Bead Type:</strong> <?= htmlspecialchars($order['bead_type'] ?? '-') ?></p>
        <?php if (!empty($order['theme_notes'])): ?>
          <p><strong>Theme / Notes:</strong> <?= nl2br(htmlspecialchars($order['theme_notes'])) ?></p>
        <?php endif; ?>
        <p><strong>Letters:</strong> <?= !empty($order['letters_text']) ? htmlspecialchars($order['letters_text']) : 'None' ?></p>
        <hr style="border:none; border-top:1px solid #f3c6d3; margin:12px 0;">
        <p><strong>Contact Number:</strong> <?= htmlspecialchars($order['contact_number']) ?></p>
        <p><strong>Delivery Address:</strong> <?= nl2br(htmlspecialchars($order['delivery_address'])) ?></p>
        <p><strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
        <p><strong>Total:</strong> ₱<?= number_format((float)$order['total'], 2) ?></p>
        <p><strong>Ordered On:</strong> <?= htmlspecialchars(date('M d, Y h:i A', strtotime($order['created_at']))) ?></p>
      </div>

      <?php if ($isPending): ?>
        <div style="display:flex; gap:12px; justify-content:center; margin-top:20px; flex-wrap:wrap;">
          <a href="edit_order.php?id=<?= (int)$order['id'] ?>" class="btn btn-pink">Edit Order</a>

          <form action="cancel_order.php" method="POST" onsubmit="return confirm('Cancel Order #<?= (int)$order['id'] ?>?');">
            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
            <button type="submit" class="btn" style="background:#b23a4e; color:#fff; border:none; cursor:pointer;">Cancel Order</button>
          </form>
        </div>
      <?php endif; ?>

      <div style="text-align:center; margin-top:20px;">
        <a href="my_orders.php">← Back to My Orders</a>
      </div>
    </div>
  </div>

  <?php $footerLink = ['label' => 'Log out', 'href' => 'logout.php']; include __DIR__ . '/includes/footer.php'; ?>
  <script src="main.js"></script>
</body>
</html>
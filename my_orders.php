<?php
require __DIR__ . '/config.php';
require_customer_login();
$activePage = 'account';

$userId = (int)$_SESSION['user_id'];

$stmt =$pdo->prepare(
    'SELECT o.id, o.total, o.status, o.payment_method, o.created_at,
            oi.series, oi.layers, oi.bead_type
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC'
);
$stmt->execute([$userId]);
$orders =$stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | My Orders</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="order-wrap">
    <div class="order-card" style="max-width: 820px;">
      <h2>My Orders 🍓</h2>
      <p class="order-sub">
        <a href="profile.php">Profile & Password</a> · <a href="shop.php">+ New Order</a>
      </p>

      <?php if (($_GET['msg'] ?? '') === 'cancelled'): ?>
        <div style="background:#e8f5e9; color:#2e7d32; padding:10px 14px; border-radius:10px; margin-bottom:14px; text-align:center; font-weight:bold;">
          Order cancelled successfully.
        </div>
      <?php endif; ?>

      <?php if (empty($orders)): ?>
        <p style="text-align:center; margin:24px 0;">You have no orders yet.</p>
        <div style="text-align:center;">
          <a href="shop.php" class="btn btn-pink">Go to Shop</a>
        </div>
      <?php else: ?>
        <div style="overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; margin-top:14px;">
            <thead>
              <tr style="border-bottom:2px solid #f3c6d3; text-align:left;">
                <th style="padding:10px;">Order #</th>
                <th style="padding:10px;">Item</th>
                <th style="padding:10px;">Total</th>
                <th style="padding:10px;">Status</th>
                <th style="padding:10px;">Date</th>
                <th style="padding:10px;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as$order): ?>
                <tr style="border-bottom:1px solid #f7dce4;">
                  <td style="padding:10px;">#<?= (int)$order['id'] ?></td>
                  <td style="padding:10px;">
                    <?= htmlspecialchars($order['series'] ?? 'Charm') ?>
                    (<?= (int)($order['layers'] ?? 3) ?>L, <?= htmlspecialchars($order['bead_type'] ?? '') ?>)
                  </td>
                  <td style="padding:10px;">₱<?= number_format((float)$order['total'], 2) ?></td>
                  <td style="padding:10px; text-transform:capitalize; font-weight:bold;">
                    <?= htmlspecialchars($order['status']) ?>
                  </td>
                  <td style="padding:10px;"><?= htmlspecialchars(date('M d, Y', strtotime($order['created_at']))) ?></td>
                  <td style="padding:10px;">
                    <a href="order_details.php?id=<?= (int)$order['id'] ?>" class="btn btn-pink" style="padding:6px 12px; font-size:0.85rem;">Details</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php $footerLink = ['label' => 'Log out', 'href' => 'logout.php']; include __DIR__ . '/includes/footer.php'; ?>
  <script src="main.js"></script>
</body>
</html>
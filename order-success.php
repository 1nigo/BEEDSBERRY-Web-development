<?php
require __DIR__ . '/config.php';
$activePage = 'products';
$orderId = (int)($_GET['order'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Order Received</title>
  <link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix">
</head>
<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="contact-form-section">
    <div class="contact-form-card">
      <h2>Order received.ᐟ</h2>
      <p class="form-sub">🍓 Thank you! We'll reach out about your charm soon.<?= $orderId ? ' (Order #' . $orderId . ')' : '' ?></p>
      <p class="contact-other-ways"><a href="shop.php">Order another series</a>.ᐟ</p>
    </div>
  </div>

  <?php $footerLink = !empty($_SESSION['user_id']) ? ['label' => 'Log out', 'href' => 'logout.php'] : null; include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
</body>
</html>

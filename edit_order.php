<?php
require __DIR__ . '/config.php';
require_customer_login();
require __DIR__ . '/includes/pricing.php';
$activePage = 'account';

$userId  = (int)$_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
        ?: filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header('Location: my_orders.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT o.*, oi.id AS item_id, oi.series, oi.layers, oi.bead_type, oi.theme_notes, oi.letters_text
     FROM orders o
     JOIN order_items oi ON oi.order_id = o.id
     WHERE o.id = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    die('Order not found.');
}

if ($order['status'] !== 'pending') {
    header('Location: order_details.php?id=' . $orderId . '&error=not_pending');
    exit;
}

$sStmt = $pdo->prepare('SELECT * FROM series WHERE LOWER(name) = LOWER(?) OR LOWER(slug) = LOWER(?) LIMIT 1');
$sStmt->execute([$order['series'], $order['series']]);
$seriesRow = $sStmt->fetch();

$beadRows   = $pdo->query('SELECT * FROM bead_types WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$validBeads = array_column($beadRows, 'name');

$errors          = [];
$layers          = (int)$order['layers'];
$beads           = $order['bead_type'];
$theme           = $order['theme_notes'] ?? '';
$wantsLetters    = !empty($order['letters_text']);
$letters         = $order['letters_text'] ?? '';
$contactNumber   = $order['contact_number'];
$deliveryAddress = $order['delivery_address'];
$paymentMethod   = $order['payment_method'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $layers          = filter_var($_POST['layers'] ?? '', FILTER_VALIDATE_INT);
    $beads           = trim($_POST['beads'] ?? '');
    $theme           = trim($_POST['theme'] ?? '');
    $wantsLetters    = ($_POST['letterChoice'] ?? 'no') === 'yes';
    $letters         = $wantsLetters ? trim($_POST['letters'] ?? '') : '';
    $contactNumber   = preg_replace('/[\s-]+/', '', trim($_POST['contact_number'] ?? ''));
    $deliveryAddress = trim($_POST['delivery_address'] ?? '');
    $paymentMethod   = trim($_POST['payment_method'] ?? '');

    if ($layers === false || $layers < 3 || $layers > 12) {
        $errors[] = 'Number of layers must be between 3 and 12.';
    }
    if (!in_array($beads, $validBeads, true)) {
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
    if (!preg_match('/^(09|\+639)\d{9}$/', $contactNumber)) {
        $errors[] = 'Please enter a valid Philippine mobile number (e.g. 09171234567).';
    }
    if (mb_strlen($deliveryAddress) < 10 || mb_strlen($deliveryAddress) > 500) {
        $errors[] = 'Delivery address must be between 10 and 500 characters.';
    }
    if (!in_array($paymentMethod, ['GCash', 'Maya', 'COD'], true)) {
        $errors[] = 'Please select a valid payment method.';
    }

    if (empty($errors)) {
        $newTotal = calculate_price($pdo, $order['series'], (int)$layers, $beads, $letters);

        try {
            $pdo->beginTransaction();

            $updOrder = $pdo->prepare(
                'UPDATE orders
                 SET contact_number = ?, delivery_address = ?, payment_method = ?, total = ?
                 WHERE id = ? AND user_id = ? AND status = ?'
            );
            $updOrder->execute([$contactNumber, $deliveryAddress, $paymentMethod, $newTotal, $orderId, $userId, 'pending']);

            if ($updOrder->rowCount() === 0) {
                throw new RuntimeException('Order status changed.');
            }

            $updItem = $pdo->prepare(
                'UPDATE order_items
                 SET layers = ?, bead_type = ?, theme_notes = ?, letters_text = ?, unit_price = ?
                 WHERE id = ? AND order_id = ?'
            );
            $updItem->execute([
                (int)$layers,
                $beads,
                $theme !== '' ? $theme : null,
                $letters !== '' ? $letters : null,
                $newTotal,
                $order['item_id'],
                $orderId
            ]);

            $pdo->commit();
            header('Location: order_details.php?id=' . $orderId . '&msg=updated');
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Unable to save changes. Please verify the order is still pending.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Edit Order #<?= (int)$orderId ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="order-wrap">
    <div class="order-card">
      <h2>Edit Order #<?= (int)$orderId ?> (<?= htmlspecialchars($order['series']) ?>)</h2>

      <?php if (!empty($errors)): ?>
        <div style="background:#ffe6eb; border:1px solid #b23a4e; color:#b23a4e; padding:10px 14px; border-radius:10px; margin-bottom:14px;">
          <?php foreach ($errors as $err): ?>
            <div>• <?= htmlspecialchars($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="edit_order.php?id=<?= (int)$orderId ?>" novalidate>
        <input type="hidden" name="order_id" value="<?= (int)$orderId ?>">

        <div class="order-field">
          <label for="layers">Number of layers (3–12)</label>
          <input type="number" id="layers" name="layers" min="3" max="12" value="<?= (int)$layers ?>">
        </div>

        <div class="order-field">
          <label for="beads">Type of beads</label>
          <select id="beads" name="beads">
            <?php foreach ($beadRows as $b): ?>
              <option value="<?= htmlspecialchars($b['name']) ?>" <?= $beads === $b['name'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($b['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($seriesRow && (int)$seriesRow['requires_theme'] === 1): ?>
          <div class="order-field">
            <label for="theme">Theme / color combo</label>
            <textarea id="theme" name="theme" maxlength="300"><?= htmlspecialchars($theme) ?></textarea>
          </div>
        <?php endif; ?>

        <div class="order-field">
          <label>Add letters?</label>
          <div class="letter-toggle">
            <label><input type="radio" name="letterChoice" value="no" <?= !$wantsLetters ? 'checked' : '' ?>> No</label>
            <label><input type="radio" name="letterChoice" value="yes" <?= $wantsLetters ? 'checked' : '' ?>> Yes</label>
          </div>
        </div>

        <div class="order-field">
          <label for="letters">Letters to add (up to 20)</label>
          <input type="text" id="letters" name="letters" maxlength="20" value="<?= htmlspecialchars($letters) ?>">
        </div>

        <div class="order-field">
          <label for="contact_number">Contact number</label>
          <input type="text" id="contact_number" name="contact_number" maxlength="15" value="<?= htmlspecialchars($contactNumber) ?>">
        </div>

        <div class="order-field">
          <label for="delivery_address">Delivery address</label>
          <textarea id="delivery_address" name="delivery_address" maxlength="500"><?= htmlspecialchars($deliveryAddress) ?></textarea>
        </div>

        <div class="order-field">
          <label for="payment_method">Payment method</label>
          <select id="payment_method" name="payment_method">
            <option value="GCash" <?= $paymentMethod === 'GCash' ? 'selected' : '' ?>>GCash</option>
            <option value="Maya" <?= $paymentMethod === 'Maya' ? 'selected' : '' ?>>Maya</option>
            <option value="COD" <?= $paymentMethod === 'COD' ? 'selected' : '' ?>>Cash on Delivery (COD)</option>
          </select>
        </div>

        <button type="submit" class="order-submit">Save Changes ʚɞ</button>
      </form>

      <div style="text-align:center; margin-top:16px;">
        <a href="order_details.php?id=<?= (int)$orderId ?>">← Back to Order Details</a>
      </div>
    </div>
  </div>

  <?php $footerLink = ['label' => 'Log out', 'href' => 'logout.php']; include __DIR__ . '/includes/footer.php'; ?>
  <script src="main.js"></script>
</body>
</html>
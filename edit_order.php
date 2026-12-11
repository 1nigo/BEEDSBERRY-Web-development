<?php
require __DIR__ . '/config.php';
require_customer();
require __DIR__ . '/includes/pricing.php';
$activePage = 'orders';

$userId  = (int)$_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
        ?: filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header('Location: my-orders.php');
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
    exit('Order not found.');
}

if (strtolower((string)$order['status']) !== 'pending') {
    header('Location: order-details.php?id=' . $orderId . '&error=not_pending');
    exit;
}

$beadOptions = [];
try {
    $bRows = $pdo->query('SELECT name, extra_price FROM bead_types WHERE is_active = 1 ORDER BY id')->fetchAll();
    foreach ($bRows as $r) {
        $beadOptions[] = [
            'name'        => (string)$r['name'],
            'extra_price' => (float)($r['extra_price'] ?? 0),
        ];
    }
} catch (Throwable $e) {
    $beadOptions = [];
}
if (empty($beadOptions)) {
    $beadOptions = [
        ['name' => 'Glass', 'extra_price' => 0.0],
        ['name' => 'Metal', 'extra_price' => 0.0],
        ['name' => 'Acrylic', 'extra_price' => 0.0],
        ['name' => 'Gemstone', 'extra_price' => 0.0],
    ];
}
$beadNames = array_column($beadOptions, 'name');

$errors          = [];
$layers          = (int)$order['layers'];
$beads           = (string)$order['bead_type'];
$theme           = (string)($order['theme_notes'] ?? '');
$letters         = (string)($order['letters_text'] ?? '');
$contactNumber   = (string)($order['contact_number'] ?? '');
$deliveryAddress = (string)($order['delivery_address'] ?? '');
$paymentMethod   = (string)($order['payment_method'] ?? '');
$isCustom        = ($order['series'] === 'Custom');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $layers          = filter_var($_POST['layers'] ?? '', FILTER_VALIDATE_INT);
    $beads           = trim((string)($_POST['beads'] ?? ''));
    $theme           = trim((string)($_POST['theme'] ?? ''));
    $letters         = trim((string)($_POST['letters'] ?? ''));
    $contactNumber   = trim((string)($_POST['contact_number'] ?? ''));
    $deliveryAddress = trim((string)($_POST['delivery_address'] ?? ''));
    $paymentMethod   = trim((string)($_POST['payment_method'] ?? ''));

    if ($layers === false || $layers < 3 || $layers > 12) {
        $errors[] = 'Number of layers must be between 3 and 12.';
    }
    if (!in_array($beads, $beadNames, true)) {
        $errors[] = 'Please select a valid bead type.';
    }
    if ($isCustom && $theme === '') {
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
    if (!preg_match('/^09\d{9}$/', preg_replace('/[\s-]/', '', $contactNumber))) {
        $errors[] = 'Please enter a valid 11-digit Philippine mobile number starting with 09.';
    }
    if (mb_strlen($deliveryAddress) < 8 || mb_strlen($deliveryAddress) > 1000) {
        $errors[] = 'Delivery address must be between 8 and 1,000 characters.';
    }
    if (!in_array($paymentMethod, ['GCash', 'Cash on Delivery', 'Bank Transfer'], true)) {
        $errors[] = 'Please select a valid payment method.';
    }

    if (empty($errors)) {
        $newTotal = calculate_price($pdo, (string)$order['series'], (int)$layers, $beads, $letters);

        try {
            $pdo->beginTransaction();

            $updOrder = $pdo->prepare(
                'UPDATE orders
                 SET contact_number = ?, delivery_address = ?, payment_method = ?, total = ?
                 WHERE id = ? AND user_id = ? AND status = ?'
            );
            $updOrder->execute([$contactNumber, $deliveryAddress, $paymentMethod, $newTotal, $orderId, $userId, 'pending']);

            if ($updOrder->rowCount() === 0) {
                throw new RuntimeException('Order is no longer pending.');
            }

            $updItem = $pdo->prepare(
                'UPDATE order_items
                 SET layers = ?, bead_type = ?, theme_notes = ?, letters_text = ?, unit_price = ?
                 WHERE id = ? AND order_id = ?'
            );
            $updItem->execute([(int)$layers, $beads, $theme, $letters, $newTotal, $order['item_id'], $orderId]);

            $pdo->commit();
            header('Location: order-details.php?id=' . $orderId . '&msg=updated');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Unable to save changes. Please verify the order is still pending.';
        }
    }
}

$previewTotal = calculate_price($pdo, (string)$order['series'], max(3, min(12, (int)$layers)), $beads, $letters);
$basePrice    = calculate_price($pdo, (string)$order['series'], 3, '', ''); // series price only, for the live total
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Order #ORD-<?= str_pad((string)$orderId, 3, '0', STR_PAD_LEFT) ?> | BeedsBerry</title>
  <link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix">
</head>
<body>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <main class="order-page">
    <header class="page-heading">
      <h1>Edit Order #ORD-<?= str_pad((string)$orderId, 3, '0', STR_PAD_LEFT) ?></h1>
      <p><?= htmlspecialchars((string)$order['series'], ENT_QUOTES, 'UTF-8') ?> Series</p>
    </header>

    <?php if (!empty($errors)): ?>
      <div class="error-note" role="alert">
        <?php foreach ($errors as $msg): ?>
          <div>• <?= htmlspecialchars((string)$msg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="edit_order.php?id=<?= (int)$orderId ?>" class="order-form-panel" id="editOrderForm" data-base-price="<?= htmlspecialchars((string)$basePrice, ENT_QUOTES, 'UTF-8') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int)$orderId ?>">

      <div class="order-field">
        <label for="layers">Number of Layers (3–12)</label>
        <input id="layers" name="layers" type="number" min="3" max="12" step="1" value="<?= (int)$layers ?>" required>
      </div>

      <div class="order-field">
        <label for="beads">Bead Type</label>
        <select id="beads" name="beads" required>
          <?php foreach ($beadOptions as $b): ?>
            <option
              value="<?= htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8') ?>"
              data-extra-price="<?= htmlspecialchars((string)$b['extra_price'], ENT_QUOTES, 'UTF-8') ?>"
              <?= $beads === $b['name'] ? 'selected' : '' ?>
            >
              <?= htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8') ?>
              <?= $b['extra_price'] > 0 ? ' (+₱' . number_format($b['extra_price'], 0) . ')' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if ($isCustom): ?>
        <div class="order-field">
          <label for="theme">Custom Theme / Design Notes</label>
          <input id="theme" name="theme" type="text" maxlength="255" value="<?= htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
      <?php endif; ?>

      <div class="order-field">
        <label for="letters">Letters (up to 20)</label>
        <input id="letters" name="letters" type="text" maxlength="20" pattern="[A-Za-z ]*" title="Letters A–Z and spaces only" value="<?= htmlspecialchars($letters, ENT_QUOTES, 'UTF-8') ?>">
      </div>

      <div class="order-field">
        <label for="contact_number">Contact Number</label>
        <input id="contact_number" name="contact_number" type="tel" maxlength="30" value="<?= htmlspecialchars($contactNumber, ENT_QUOTES, 'UTF-8') ?>" required>
      </div>

      <div class="order-field">
        <label for="delivery_address">Delivery Address</label>
        <input id="delivery_address" name="delivery_address" type="text" maxlength="1000" value="<?= htmlspecialchars($deliveryAddress, ENT_QUOTES, 'UTF-8') ?>" required>
      </div>

      <div class="order-field">
        <label for="payment_method">Payment Method</label>
        <select id="payment_method" name="payment_method" required>
          <option value="GCash" <?= $paymentMethod === 'GCash' ? 'selected' : '' ?>>GCash</option>
          <option value="Cash on Delivery" <?= $paymentMethod === 'Cash on Delivery' ? 'selected' : '' ?>>Cash on Delivery</option>
          <option value="Bank Transfer" <?= $paymentMethod === 'Bank Transfer' ? 'selected' : '' ?>>Bank Transfer</option>
        </select>
      </div>

      <p class="summary-total" style="margin:14px 0;">
        Estimated Total: <strong id="editPriceTotal">₱<?= number_format($previewTotal, 2) ?></strong>
      </p>

      <button type="submit" class="pink-button">Save Changes</button>
      <p style="margin-top:14px;"><a href="order-details.php?id=<?= (int)$orderId ?>">← Back to Order Details</a></p>
    </form>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="main.js" defer></script>
  <script>
  (() => {
    const form = document.getElementById('editOrderForm');
    if (!form) return;
    const base = Number(form.dataset.basePrice || 0);
    const layers = document.getElementById('layers');
    const beads = document.getElementById('beads');
    const letters = document.getElementById('letters');
    const out = document.getElementById('editPriceTotal');
    function update() {
      const n = parseInt(layers.value, 10);
      const layerCount = n >= 3 && n <= 12 ? n : 3;
      const opt = beads.selectedOptions[0];
      const extra = opt ? Number(opt.dataset.extraPrice || 0) : 0;
      const letterCount = Array.from(letters.value.trim()).length;
      const total = base + (layerCount - 3) * 10 + letterCount * 0.25 + extra;
      out.textContent = '₱' + total.toFixed(2);
    }
    layers.addEventListener('input', update);
    beads.addEventListener('change', update);
    letters.addEventListener('input', update);
  })();
  </script>
</body>
</html>

<?php
require __DIR__ . '/config.php';
require_customer_login();
$activePage = 'products';

$seriesRows = $pdo->query('SELECT * FROM series WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$beadRows   = $pdo->query('SELECT * FROM bead_types WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

$pricingMap = [];
foreach ($seriesRows as $r) {
    $pricingMap[$r['slug']] = [
        'label'         => $r['name'],
        'requiresTheme' => (bool)$r['requires_theme'],
        'base3'         => (float)$r['base_3_price'],
        'base4'         => (float)$r['base_4_price'],
        'base5'         => (float)$r['base_5_price'],
        'extraLayer'    => (float)$r['extra_layer_price'],
        'letterPrice'   => (float)$r['letter_price'],
    ];
}
$beadMap = array_column($beadRows, 'extra_price', 'name');

$series = strtolower(trim($_GET['series'] ?? ''));
if (!isset($pricingMap[$series])) {
    $series = array_key_first($pricingMap) ?? 'pink';
}

$errors = $_SESSION['order_errors'] ?? [];
$old    = $_SESSION['order_old'] ?? [];
unset($_SESSION['order_errors'], $_SESSION['order_old']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Build Your Charm</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="order-wrap">
    <div class="order-card">
      <h2 id="orderTitle">Build your charm.ᐟ</h2>
      <p class="order-sub" id="orderSub">Fill this out and we'll craft it just for you 🍓</p>

      <?php if (!empty($errors)): ?>
        <div style="background:#ffe6eb; border:1px solid #b23a4e; color:#b23a4e; padding:10px 14px; border-radius:10px; margin-bottom:14px;">
          <?php foreach ($errors as $err): ?>
            <div>• <?= htmlspecialchars($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form id="orderForm" action="process_order.php" method="POST" novalidate>
        <input type="hidden" id="series" name="series" value="<?= htmlspecialchars($series) ?>">

        <div class="order-field" id="group-layers">
          <label for="layers">Number of layers (3–12)</label>
          <input type="number" id="layers" name="layers" min="3" max="12" value="<?= htmlspecialchars((string)($old['layers'] ?? 3)) ?>">
          <span class="order-error">Please enter 3 to 12 layers.</span>
        </div>

        <div class="order-field" id="group-beads">
          <label for="beads">Type of beads</label>
          <select id="beads" name="beads">
            <option value="" disabled <?= empty($old['beads']) ? 'selected' : '' ?>>Choose a bead type.ᐟ</option>
            <?php foreach ($beadRows as $b): ?>
              <option value="<?= htmlspecialchars($b['name']) ?>" <?= ($old['beads'] ?? '') === $b['name'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($b['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="order-error">Please choose a bead type.</span>
        </div>

        <div class="order-field" id="theme-field">
          <label for="theme">Theme / color combo</label>
          <textarea id="theme" name="theme" maxlength="300" placeholder="Tell us the colors or vibe you're going for.ᐟ"><?= htmlspecialchars($old['theme'] ?? '') ?></textarea>
          <span class="order-error">Please tell us your theme or color combo (max 300 chars).</span>
        </div>

        <div class="order-field" id="group-letterChoice">
          <label>Add letters?</label>
          <div class="letter-toggle">
            <label><input type="radio" name="letterChoice" value="no" <?= ($old['letterChoice'] ?? 'no') !== 'yes' ? 'checked' : '' ?>> No</label>
            <label><input type="radio" name="letterChoice" value="yes" <?= ($old['letterChoice'] ?? '') === 'yes' ? 'checked' : '' ?>> Yes</label>
          </div>
        </div>

        <div class="order-field" id="letters-field">
          <label for="letters">Letters to add (up to 20)</label>
          <input type="text" id="letters" name="letters" placeholder="e.g. JUDE" maxlength="20" value="<?= htmlspecialchars($old['letters'] ?? '') ?>">
          <span class="order-error">Please enter 1 to 20 characters.</span>
        </div>

        <div class="order-field" id="group-contact">
          <label for="contact_number">Contact number</label>
          <input type="text" id="contact_number" name="contact_number" placeholder="e.g. 09171234567" maxlength="15" value="<?= htmlspecialchars($old['contact_number'] ?? '') ?>">
          <span class="order-error">Please enter a valid PH mobile number (e.g. 09171234567).</span>
        </div>

        <div class="order-field" id="group-address">
          <label for="delivery_address">Delivery address</label>
          <textarea id="delivery_address" name="delivery_address" maxlength="500" placeholder="Complete delivery address"><?= htmlspecialchars($old['delivery_address'] ?? '') ?></textarea>
          <span class="order-error">Please enter your complete delivery address (at least 10 characters).</span>
        </div>

        <div class="order-field" id="group-payment">
          <label for="payment_method">Payment method</label>
          <select id="payment_method" name="payment_method">
            <option value="" disabled <?= empty($old['payment_method']) ? 'selected' : '' ?>>Choose payment method.ᐟ</option>
            <option value="GCash" <?= ($old['payment_method'] ?? '') === 'GCash' ? 'selected' : '' ?>>GCash</option>
            <option value="Maya" <?= ($old['payment_method'] ?? '') === 'Maya' ? 'selected' : '' ?>>Maya</option>
            <option value="COD" <?= ($old['payment_method'] ?? '') === 'COD' ? 'selected' : '' ?>>Cash on Delivery (COD)</option>
          </select>
          <span class="order-error">Please select a payment method.</span>
        </div>

        <div class="price-box">
          <span class="price-label">Estimated total</span>
          <span class="price-value" id="priceTotal">₱0.00</span>
        </div>

        <button type="submit" class="order-submit">Submit Order ʚɞ</button>
      </form>
    </div>
  </div>

  <?php $footerLink = ['label' => 'Log out', 'href' => 'logout.php']; include __DIR__ . '/includes/footer.php'; ?>

  <script>
    window.DB_PRICING = <?= json_encode(['series' => $pricingMap, 'beads' => $beadMap]) ?>;
  </script>
  <script src="main.js"></script>
  <script src="order.js"></script>
</body>
</html>
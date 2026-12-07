<?php
require __DIR__ . '/config.php';
require_customer();
$activePage = 'products';

$series = $_GET['series'] ?? '';
$allowedSeries = ['Pink', 'Purple', 'Blue', 'Custom'];
if (!in_array($series, $allowedSeries, true)) {
    $series = '';
}

$showError = ($_GET['error'] ?? '') !== '' ? ($_GET['error'] ?? '') : '';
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

      <?php if ($showError === 'invalid'): ?>
        <p style="color:#b23a4e; text-align:center; font-weight:bold;">Please check every field and try again.</p>
      <?php elseif ($showError === 'server'): ?>
        <p style="color:#b23a4e; text-align:center; font-weight:bold;">Something went wrong saving your order — please try again.</p>
      <?php endif; ?>

      <form id="orderForm" action="process_order.php" method="POST" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" id="series" name="series" value="<?= htmlspecialchars($series) ?>">

        <div class="order-field" id="group-layers">
          <label for="layers">Number of layers</label>
          <input type="number" id="layers" name="layers" min="3" max="12" value="3">
          <span class="order-error">Please enter at least 3 layers.</span>
        </div>

        <div class="order-field" id="group-beads">
          <label for="beads">Type of beads</label>
          <select id="beads" name="beads">
            <option value="" disabled selected>Choose a bead type.ᐟ</option>
            <option value="Glass">Glass</option>
            <option value="Metal">Metal</option>
            <option value="Acrylic">Acrylic</option>
            <option value="Gemstone">Gemstone</option>
          </select>
          <span class="order-error">Please choose a bead type.</span>
        </div>

        <div class="order-field" id="theme-field">
          <label for="theme">Theme / color combo</label>
          <textarea id="theme" name="theme" placeholder="Tell us the colors or vibe you're going for.ᐟ"></textarea>
          <span class="order-error">Please tell us your theme or color combo.</span>
        </div>

        <div class="order-field" id="group-letterChoice">
          <label>Add letters?</label>
          <div class="letter-toggle">
            <label><input type="radio" name="letterChoice" value="no" checked> No</label>
            <label><input type="radio" name="letterChoice" value="yes"> Yes</label>
          </div>
        </div>

        <div class="order-field" id="letters-field">
          <label for="letters">Letters to add</label>
          <input type="text" id="letters" name="letters" placeholder="e.g. JUDE" maxlength="20">
          <span class="order-error">Please enter the letters you'd like added.</span>
        </div>

        <div class="price-box">
          <span class="price-label">Estimated total</span>
          <span class="price-value" id="priceTotal">₱0.00</span>
        </div>

        <button type="submit" class="order-submit">Submit Order ʚɞ</button>
      </form>
    </div>
  </div>

<?php
$footerLink = ['label' => 'Log out', 'href' => 'logout.php'];
include __DIR__ . '/includes/footer.php';
?>

  <script src="main.js"></script>
  <script src="order.js"></script>
</body>
</html>

<?php
require __DIR__ . '/config.php';
require_customer();
$activePage = 'products';

// Preserve the decoded URL value exactly; only validate that it is a supported series.
$series = isset($_GET['series']) ? (string)$_GET['series'] : 'Pink';
$allowedSeries = ['Pink', 'Purple', 'Blue', 'Custom'];
$validSeries = in_array($series, $allowedSeries, true);
if (!$validSeries) { $series = 'Pink'; }

$priceStmt = $pdo->prepare('SELECT MIN(price) FROM products WHERE series = ? AND is_active = 1');
$priceStmt->execute([$series]);
$basePrice = $priceStmt->fetchColumn();
if ($basePrice === false || $basePrice === null) {
    // No active product price exists for this series: do not silently use a stale hardcoded price.
    $basePrice = 0;
    $priceUnavailable = true;
} else {
    $basePrice = (float)$basePrice;
    $priceUnavailable = false;
}
$images = ['Pink'=>'pink_series.jpg','Purple'=>'purple_series.jpg','Blue'=>'blue_series.jpg','Custom'=>'custom_series.jpg'];
$layerFee = 10.00;
$letterFee = 0.25;
$error = $_GET['error'] ?? '';
?>
<<<<<<< HEAD
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create Your Order | BeedsBerry</title><link rel="stylesheet" href="style.css?v=20261206-admin-shell"></head><body>
<?php include __DIR__.'/includes/header.php'; ?>
<main class="order-page">
<header class="page-heading"><h1>♡ &nbsp; Create Your Order &nbsp; ♡</h1><p>Personalize your handmade bead accessory.</p></header>
<?php if ($error): ?><p class="error-note" role="alert"><?= $error === 'server' ? 'We could not save your order. Please try again.' : ($error === 'price' ? 'Pricing for this series is unavailable. Please contact us.' : 'Please review the highlighted details and try again.') ?></p><?php endif; ?>
<?php if ($priceUnavailable): ?><p class="error-note" role="alert">Pricing for this series is currently unavailable. Please contact us before ordering.</p><?php endif; ?>
<form id="orderForm" action="process_order.php" method="post" class="order-layout" data-series="<?=htmlspecialchars($series, ENT_QUOTES)?>" data-base-price="<?=htmlspecialchars((string)$basePrice, ENT_QUOTES)?>" data-layer-fee="<?=number_format($layerFee,2,'.','')?>" data-letter-fee="<?=number_format($letterFee,2,'.','')?>" data-price-unavailable="<?=$priceUnavailable?'1':'0'?>">
<p id="order-client-error" class="error-note" role="alert" hidden>Please check the highlighted fields. Layers must be between 3 and 12, and your contact number must be a valid 11-digit Philippine mobile number.</p><section class="order-form-panel">
<div class="form-section"><div class="step-heading"><b>01</b><strong>Selected Series</strong></div><div class="selected-series"><img src="image/<?=htmlspecialchars($images[$series])?>" alt=""><div><strong><?=htmlspecialchars($series)?> Series</strong><p>Elegant and timeless.</p><input type="hidden" id="series" name="series" value="<?=htmlspecialchars($series, ENT_QUOTES)?>"></div></div></div>
<div class="form-section"><div class="step-heading"><b>02</b><strong>Customize Your Design</strong></div>
<div class="order-fields-grid">
<div class="order-field" id="group-layers"><label for="layers">♡ Number of Layers (3–12)</label><input id="layers" name="layers" type="number" min="3" max="12" step="1" value="3" inputmode="numeric" required><small class="field-error" id="layers-error" role="alert">Please select between 3 and 12 layers.</small></div>
<div class="order-field" id="group-beads"><label for="beads">♡ Bead Type</label><select id="beads" name="beads" required><option value="" selected disabled>Select bead type...</option><option>Glass</option><option>Metal</option><option>Acrylic</option><option>Gemstone</option></select><small class="field-error">Please choose a bead type.</small></div>
<div class="order-field" id="theme-field" <?=$series==='Custom'?'':'hidden'?>><label for="theme">♡ Custom Theme / Design Notes</label><input id="theme" name="theme" type="text" maxlength="255" placeholder="Describe your theme or special request" <?=$series==='Custom'?'required':''?>><small class="field-error">Please describe your custom theme.</small></div>
<div class="order-field"><label for="letters">♡ Letters (up to 20)</label><input id="letters" name="letters" type="text" maxlength="20" placeholder="Optional letters..."><small class="field-error">Letters can contain up to 20 characters.</small></div>
</div></div>
<div class="form-section"><div class="step-heading"><b>03</b><strong>Delivery Information</strong></div>
<div class="delivery-grid">
<div class="order-field"><label for="contact_number">Contact Number</label><input id="contact_number" name="contact_number" type="tel" maxlength="30" placeholder="09XX XXX XXXX" required><small class="field-error">Enter a valid 11-digit Philippine mobile number starting with 09.</small></div>
<div class="order-field"><label for="delivery_address">Delivery Address</label><input id="delivery_address" name="delivery_address" type="text" maxlength="1000" placeholder="Enter your complete address..." required><small class="field-error">Please enter a complete delivery address (at least 8 characters).</small></div>
<div class="order-field"><label for="payment_method">Payment Method</label><select id="payment_method" name="payment_method" required><option value="" disabled selected>Choose payment method...</option><option>GCash</option><option>Cash on Delivery</option><option>Bank Transfer</option></select><small class="field-error">Please select a payment method.</small></div>
</div></div>
</section>
<aside class="order-summary"><h2>Order Summary</h2><div class="summary-body"><p>Base Price <strong id="basePrice">₱<?=number_format($basePrice,2)?></strong></p><p>Customization <strong id="customPrice">₱0.00</strong></p><hr><p class="summary-total">Total <strong id="priceTotal">₱<?=number_format($basePrice,2)?></strong></p></div><button class="pink-button place-order" type="submit" <?=$priceUnavailable?'disabled':''?>>PLACE ORDER ♡</button></aside>
</form></main>
<?php include __DIR__.'/includes/footer.php'; ?>
<script src="order.js" defer></script><script src="main.js" defer></script></body></html>
=======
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
>>>>>>> Gege

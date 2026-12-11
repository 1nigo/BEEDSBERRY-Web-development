<?php
require __DIR__ . '/config.php';
require_customer();
$activePage = 'products';

$dbSeries = [];
try {
    $sRows = $pdo->query('SELECT DISTINCT series FROM products WHERE is_active = 1 AND series IS NOT NULL AND series <> "" ORDER BY series')->fetchAll();
    foreach ($sRows as $r) {
        $dbSeries[] = (string)$r['series'];
    }
} catch (Throwable $e) {
    $dbSeries = [];
}
$allowedSeries = !empty($dbSeries) ? $dbSeries : ['Pink', 'Purple', 'Blue', 'Custom'];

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

$series = isset($_GET['series']) ? trim((string)$_GET['series']) : $allowedSeries[0];
if (!in_array($series, $allowedSeries, true)) {
    $series = $allowedSeries[0];
}

$priceStmt = $pdo->prepare('SELECT MIN(price) FROM products WHERE series = ? AND is_active = 1');
$priceStmt->execute([$series]);
$basePrice = $priceStmt->fetchColumn();

if ($basePrice === false || $basePrice === null) {
    $basePrice = 0;
    $priceUnavailable = true;
} else {
    $basePrice = (float)$basePrice;
    $priceUnavailable = false;
}

$images = [
    'Pink'   => 'pink_series.jpg',
    'Purple' => 'purple_series.jpg',
    'Blue'   => 'blue_series.jpg',
    'Custom' => 'custom_series.jpg',
];
$seriesImg = $images[$series] ?? 'pink_series.jpg';

$layerFee = 10.00;
$letterFee = 0.25;
$error = $_GET['error'] ?? '';
$validationErrors = $_SESSION['order_errors'] ?? [];
unset($_SESSION['order_errors']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Your Order | BeedsBerry</title>
    <link rel="stylesheet" href="style.css?v=20261206-admin-shell">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main class="order-page">
    <header class="page-heading">
        <h1>♡ &nbsp; Create Your Order &nbsp; ♡</h1>
        <p>Personalize your handmade bead accessory.</p>
    </header>

    <?php if (!empty($validationErrors)): ?>
        <div class="error-note" role="alert">
            <?php foreach ($validationErrors as $msg): ?>
                <div>• <?= htmlspecialchars((string)$msg, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($error): ?>
        <p class="error-note" role="alert">
            <?= $error === 'server'
                ? 'We could not save your order. Please try again.'
                : ($error === 'price'
                    ? 'Pricing for this series is unavailable. Please contact us.'
                    : 'Please review the highlighted details and try again.') ?>
        </p>
    <?php endif; ?>

    <?php if ($priceUnavailable): ?>
        <p class="error-note" role="alert">
            Pricing for this series is currently unavailable. Please contact us before ordering.
        </p>
    <?php endif; ?>

    <form
        id="orderForm"
        action="process_order.php"
        method="post"
        class="order-layout"
        data-series="<?= htmlspecialchars($series, ENT_QUOTES, 'UTF-8') ?>"
        data-base-price="<?= htmlspecialchars((string)$basePrice, ENT_QUOTES, 'UTF-8') ?>"
        data-layer-fee="<?= number_format($layerFee, 2, '.', '') ?>"
        data-letter-fee="<?= number_format($letterFee, 2, '.', '') ?>"
        data-price-unavailable="<?= $priceUnavailable ? '1' : '0' ?>"
    >
        <?= csrf_field() ?>

        <p id="order-client-error" class="error-note" role="alert" hidden>
            Please check the highlighted fields. Layers must be between 3 and 12, and your contact number must be a valid 11-digit Philippine mobile number.
        </p>

        <section class="order-form-panel">
            <div class="form-section">
                <div class="step-heading">
                    <b>01</b>
                    <strong>Selected Series</strong>
                </div>

                <div class="selected-series">
                    <img src="image/<?= htmlspecialchars($seriesImg, ENT_QUOTES, 'UTF-8') ?>" alt="">
                    <div>
                        <strong><?= htmlspecialchars($series, ENT_QUOTES, 'UTF-8') ?> Series</strong>
                        <p>Elegant and timeless.</p>
                        <input type="hidden" id="series" name="series" value="<?= htmlspecialchars($series, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="step-heading">
                    <b>02</b>
                    <strong>Customize Your Design</strong>
                </div>

                <div class="order-fields-grid">
                    <div class="order-field" id="group-layers">
                        <label for="layers">♡ Number of Layers (3–12)</label>
                        <input id="layers" name="layers" type="number" min="3" max="12" step="1" value="3" inputmode="numeric" required>
                        <small class="field-error" id="layers-error" role="alert">Please select between 3 and 12 layers.</small>
                    </div>

                    <div class="order-field" id="group-beads">
                        <label for="beads">♡ Bead Type</label>
                        <select id="beads" name="beads" required>
                            <option value="" selected disabled>Select bead type...</option>
                            <?php foreach ($beadOptions as $b): ?>
                                <option
                                    value="<?= htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-extra-price="<?= htmlspecialchars((string)$b['extra_price'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <?= htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8') ?>
                                    <?= $b['extra_price'] > 0 ? ' (+₱' . number_format($b['extra_price'], 0) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error">Please choose a bead type.</small>
                    </div>

                    <div class="order-field" id="theme-field" <?= $series === 'Custom' ? '' : 'hidden' ?>>
                        <label for="theme">♡ Custom Theme / Design Notes</label>
                        <input id="theme" name="theme" type="text" maxlength="255" placeholder="Describe your theme or special request" <?= $series === 'Custom' ? 'required' : '' ?>>
                        <small class="field-error">Please describe your custom theme.</small>
                    </div>

                    <div class="order-field">
                        <label for="letters">♡ Letters (up to 20)</label>
                        <input id="letters" name="letters" type="text" maxlength="20" pattern="[A-Za-z ]*" title="Letters A–Z and spaces only" placeholder="Optional letters (A–Z)...">
                        <small class="field-error">Letters can contain up to 20 characters.</small>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="step-heading">
                    <b>03</b>
                    <strong>Delivery Information</strong>
                </div>

                <div class="delivery-grid">
                    <div class="order-field">
                        <label for="contact_number">Contact Number</label>
                        <input id="contact_number" name="contact_number" type="tel" maxlength="30" placeholder="09XX XXX XXXX" required>
                        <small class="field-error">Enter a valid 11-digit Philippine mobile number starting with 09.</small>
                    </div>

                    <div class="order-field">
                        <label for="delivery_address">Delivery Address</label>
                        <input id="delivery_address" name="delivery_address" type="text" maxlength="1000" placeholder="Enter your complete address..." required>
                        <small class="field-error">Please enter a complete delivery address (at least 8 characters).</small>
                    </div>

                    <div class="order-field">
                        <label for="payment_method">Payment Method</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="" disabled selected>Choose payment method...</option>
                            <option>GCash</option>
                            <option>Cash on Delivery</option>
                            <option>Bank Transfer</option>
                        </select>
                        <small class="field-error">Please select a payment method.</small>
                    </div>
                </div>
            </div>
        </section>

        <aside class="order-summary">
            <h2>Order Summary</h2>
            <div class="summary-body">
                <p>Base Price <strong id="basePrice">₱<?= number_format($basePrice, 2) ?></strong></p>
                <p>Customization <strong id="customPrice">₱0.00</strong></p>
                <hr>
                <p class="summary-total">Total <strong id="priceTotal">₱<?= number_format($basePrice, 2) ?></strong></p>
            </div>

            <button class="pink-button place-order" type="submit" <?= $priceUnavailable ? 'disabled' : '' ?>>
                PLACE ORDER ♡
            </button>
        </aside>
    </form>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="order.js" defer></script>
<script src="main.js" defer></script>

</body>
</html>

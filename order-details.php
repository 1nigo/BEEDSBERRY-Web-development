<?php
require __DIR__ . '/config.php';
require_customer();
require __DIR__ . '/includes/pricing.php';

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT o.*, u.first_name, u.last_name, u.email, oi.series, oi.layers, oi.bead_type, oi.theme_notes, oi.letters_text FROM orders o JOIN users u ON u.id = o.user_id LEFT JOIN order_items oi ON oi.order_id = o.id WHERE o.id = ? AND o.user_id = ?');
$s->execute([$id, (int)$_SESSION['user_id']]);
$o = $s->fetch();
if (!$o) {
    http_response_code(404);
    exit('Order not found.');
}

$steps = ['pending', 'confirmed', 'in_production', 'ready', 'completed'];
$current = array_search(strtolower($o['status']), $steps, true);
$imgs = ['Pink' => 'ref_catalog_classic.jpg', 'Purple' => 'ref_catalog_custom.jpg', 'Blue' => 'ref_catalog_floral.jpg', 'Custom' => 'ref_catalog_special.jpg'];

$layers = (int)($o['layers'] ?? 3);
$lettersText = (string)($o['letters_text'] ?? '');
$custom = max(0, $layers - 3) * 10.00 + preg_match_all('/./us', trim($lettersText)) * 0.25;
$base = max(0, (float)$o['total'] - $custom);
$isPending = (strtolower((string)$o['status']) === 'pending');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Order Details | BeedsBerry</title><link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix"></head><body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main class="account-wrap"><h1>Order Details ♡</h1><p class="muted">Here are the details of your order.</p>

<?php if (($_GET['msg'] ?? '') === 'updated'): ?>
    <p class="notice" role="status">Order updated and total recalculated.</p>
<?php elseif (($_GET['error'] ?? '') === 'not_pending'): ?>
    <p class="error-note" role="alert">Only pending orders can be edited or cancelled.</p>
<?php endif; ?>

<?php if (strtolower((string)$o['status']) !== 'cancelled'): ?>
<div class="tracking-steps"><?php foreach ($steps as $i => $step): ?><div class="track-step <?= ($current !== false && $i <= $current) ? 'done' : '' ?>"><span><?= ['✓', '♡', '✿', '▣', '♥'][$i] ?></span><?= htmlspecialchars(ucwords(str_replace('_', ' ', $step)), ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="details-grid"><section class="panel"><h2>Order #ORD-<?= str_pad((string)$o['id'], 3, '0', STR_PAD_LEFT) ?></h2><p class="muted"><?= htmlspecialchars(date('F j, Y', strtotime($o['created_at'])), ENT_QUOTES, 'UTF-8') ?></p>
<div class="order-product-detail"><img src="image/<?= htmlspecialchars($imgs[$o['series'] ?? 'Pink'] ?? $imgs['Pink'], ENT_QUOTES, 'UTF-8') ?>" alt="Ordered handmade bracelet"><div><strong><?= htmlspecialchars($o['series'] ?? 'Beaded accessory', ENT_QUOTES, 'UTF-8') ?> Series</strong><p>Layers: <?= $layers ?></p><p>Bead Type: <?= htmlspecialchars($o['bead_type'] ?? '—', ENT_QUOTES, 'UTF-8') ?></p><?php if (!empty($o['theme_notes'])): ?><p>Theme Notes: <?= nl2br(htmlspecialchars((string)$o['theme_notes'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?><p>Letters: <?= htmlspecialchars($lettersText !== '' ? $lettersText : 'None', ENT_QUOTES, 'UTF-8') ?></p></div></div>
<h3>Customer Information</h3><p><b>Name:</b> <?= htmlspecialchars($o['first_name'] . ' ' . $o['last_name'], ENT_QUOTES, 'UTF-8') ?></p><p><b>Email:</b> <?= htmlspecialchars($o['email'], ENT_QUOTES, 'UTF-8') ?></p><p><b>Contact Number:</b> <?= htmlspecialchars($o['contact_number'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?></p><p><b>Delivery Address:</b> <?= nl2br(htmlspecialchars($o['delivery_address'] ?? 'Not provided', ENT_QUOTES, 'UTF-8')) ?></p><p><b>Payment Method:</b> <?= htmlspecialchars($o['payment_method'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?></p></section>
<aside class="panel order-detail-summary"><h2>Order Summary</h2><p>Base Price <strong>₱<?= number_format($base, 2) ?></strong></p><p>Customization <strong>₱<?= number_format($custom, 2) ?></strong></p><hr><p class="grand-total">Total <strong>₱<?= number_format((float)$o['total'], 2) ?></strong></p><span class="status-pill status-<?= htmlspecialchars(strtolower(str_replace([' ', '_'], '-', $o['status'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $o['status'])), ENT_QUOTES, 'UTF-8') ?></span>

<?php if ($isPending): ?>
    <a class="btn btn-soft full" href="edit_order.php?id=<?= (int)$o['id'] ?>">Edit Order</a>
    <form action="cancel_order.php" method="post" onsubmit="return confirm('Cancel Order #ORD-<?= str_pad((string)$o['id'], 3, '0', STR_PAD_LEFT) ?>?');">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
        <button type="submit" class="btn btn-soft full">Cancel Order</button>
    </form>
<?php endif; ?>

<a class="btn btn-soft full" href="contact.php">Contact Support</a><a class="pink-button full" href="my-orders.php">Back to Orders</a></aside></div></main>
<?php include __DIR__ . '/includes/footer.php'; ?><script src="main.js" defer></script></body></html>

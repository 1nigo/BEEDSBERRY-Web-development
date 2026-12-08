<?php
require __DIR__.'/config.php';
require_admin_login();

$id = (int)($_GET['id'] ?? 0);

$s = $pdo->prepare(
    'SELECT o.*,u.first_name,u.last_name,u.email,
            oi.series,oi.layers,oi.bead_type,
            oi.theme_notes,oi.letters_text
     FROM orders o
     JOIN users u ON u.id=o.user_id
     LEFT JOIN order_items oi ON oi.order_id=o.id
     WHERE o.id=?'
);

$s->execute([$id]);
$o = $s->fetch();

if (!$o) {
    http_response_code(404);
    exit('Order not found');
}

include __DIR__.'/includes/admin_head.php';
?>

<h1>
    Order #ORD-<?=str_pad((string)$o['id'], 3, '0', STR_PAD_LEFT)?>
</h1>

<section class="panel">

    <h2>Customer</h2>

    <p>
        <?=htmlspecialchars($o['first_name'].' '.$o['last_name'], ENT_QUOTES, 'UTF-8')?>
        ·
        <?=htmlspecialchars($o['email'], ENT_QUOTES, 'UTF-8')?>
    </p>

    <p>
        Contact:
        <?=htmlspecialchars($o['contact_number'] ?? '—', ENT_QUOTES, 'UTF-8')?>
    </p>

    <p>
        Address:
        <?=nl2br(htmlspecialchars($o['delivery_address'] ?? '—', ENT_QUOTES, 'UTF-8'))?>
    </p>

    <p>
        Payment:
        <?=htmlspecialchars($o['payment_method'] ?? '—', ENT_QUOTES, 'UTF-8')?>
    </p>

    <hr>

    <h2>Order Item</h2>

    <p>
        <?=htmlspecialchars($o['series'] ?? '—', ENT_QUOTES, 'UTF-8')?>
        ·
        <?= (int)($o['layers'] ?? 0) ?> layers
        ·
        <?=htmlspecialchars($o['bead_type'] ?? '—', ENT_QUOTES, 'UTF-8')?>
    </p>

    <p>
        <?=nl2br(htmlspecialchars($o['theme_notes'] ?? '', ENT_QUOTES, 'UTF-8'))?>
    </p>

    <p>
        Letters:
        <?=htmlspecialchars($o['letters_text'] ?: 'None', ENT_QUOTES, 'UTF-8')?>
    </p>

    <h2>
        Total: ₱<?=number_format((float)$o['total'], 2)?>
    </h2>

<h2>Update Order Status</h2>

<form action="admin-orders.php" method="POST">
    <?= csrf_field() ?>

    <input type="hidden" name="id" value="<?=(int)$o['id']?>">

    <select name="status" required>
        <?php foreach (['pending', 'confirmed', 'in_production', 'ready', 'completed'] as $status): ?>
            <option value="<?=$status?>" <?=$o['status'] === $status ? 'selected' : ''?>>
                <?=ucwords(str_replace('_', ' ', $status))?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Update Status</button>
</form>

    <a href="admin-orders.php">← Back to Orders</a>

</section>

<?php include __DIR__.'/includes/admin_foot.php'; ?>

<?php
require __DIR__ . '/_init.php';

$id = (int)($_GET['id'] ?? 0);
$order = db_query(
    'SELECT o.*, u.first_name, u.last_name, u.email, u.id AS uid
       FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [$id]
)->fetch();

if (!$order) {
    flash('That order does not exist.', 'err');
    redirect('orders.php');
}

$items = db_query('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$id])->fetchAll();

admin_header('Order #' . $id, 'orders');
?>
<p><a href="orders.php">‹ Back to orders</a></p>

<div class="two-col">
  <div class="panel">
    <h2 style="margin-top:0">Order</h2>
    <dl class="kv">
      <dt>Order #</dt><dd><?= (int)$order['id'] ?></dd>
      <dt>Placed</dt><dd><?= h(date('M j, Y g:ia', strtotime($order['created_at']))) ?></dd>
      <dt>Status</dt><dd><span class="badge <?= h($order['status']) ?>"><?= h(ORDER_STATUSES[$order['status']] ?? $order['status']) ?></span></dd>
      <dt>Total</dt><dd><strong><?= h(peso($order['total'])) ?></strong></dd>
    </dl>
  </div>
  <div class="panel">
    <h2 style="margin-top:0">Customer</h2>
    <dl class="kv">
      <dt>Name</dt><dd><?= h($order['first_name'] . ' ' . $order['last_name']) ?></dd>
      <dt>Email</dt><dd><a href="mailto:<?= h($order['email']) ?>"><?= h($order['email']) ?></a></dd>
      <dt>Account</dt><dd><a href="customer_edit.php?id=<?= (int)$order['uid'] ?>">View / edit customer</a></dd>
    </dl>
  </div>
</div>

<h2>Items</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Series</th><th>Layers</th><th>Beads</th><th>Theme / colors</th><th>Letters</th><th>Price</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= h($it['series']) ?></td>
        <td><?= (int)$it['layers'] ?></td>
        <td><?= h($it['bead_type']) ?></td>
        <td style="white-space:pre-wrap;max-width:320px"><?= h($it['theme_notes']) ?></td>
        <td><?= h($it['letters_text']) ?></td>
        <td><?= h(peso($it['unit_price'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6" class="empty">No items on this order.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="panel" style="margin-top:18px">
  <h2 style="margin-top:0">Update status</h2>
  <form method="post" action="orders.php" class="toolbar" style="margin:0">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="status">
    <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
    <input type="hidden" name="back" value="">
    <select name="status">
      <?php foreach (ORDER_STATUSES as $k => $label): ?>
        <option value="<?= h($k) ?>" <?= $k === $order['status'] ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Save status</button>
  </form>

  <?php if ($order['status'] === 'cancelled'): ?>
    <form method="post" action="orders.php" style="margin-top:14px" onsubmit="return confirm('Permanently delete this cancelled order?');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
      <button class="btn danger" type="submit">Delete cancelled order</button>
    </form>
  <?php else: ?>
    <p class="muted" style="margin-bottom:0">Only cancelled orders can be deleted.</p>
  <?php endif; ?>
</div>
<?php admin_footer();

<?php
require __DIR__ . '/_init.php';

$totalOrders   = (int)db_query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrders = (int)db_query("SELECT COUNT(*) FROM orders WHERE status = ?", ['pending'])->fetchColumn();
// Revenue = money from completed orders. Open orders are shown as "in the pipeline".
$revenue  = (float)db_query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = ?", ['completed'])->fetchColumn();
$pipeline = (float)db_query(
    "SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN (?, ?, ?, ?)",
    ['pending', 'confirmed', 'in_production', 'ready']
)->fetchColumn();
$customers = (int)db_query('SELECT COUNT(*) FROM users')->fetchColumn();
$unread    = (int)db_query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

$latest = db_query(
    'SELECT o.id, o.total, o.status, o.created_at, u.first_name, u.last_name, u.email
       FROM orders o JOIN users u ON u.id = o.user_id
      ORDER BY o.created_at DESC, o.id DESC
      LIMIT ?', [8]
)->fetchAll();

admin_header('Dashboard', 'dashboard');
?>
<div class="cards">
  <a class="card" href="orders.php" style="text-decoration:none">
    <span class="num"><?= $totalOrders ?></span><span class="lbl">Total orders</span>
  </a>
  <a class="card" href="orders.php?status=pending" style="text-decoration:none">
    <span class="num"><?= $pendingOrders ?></span><span class="lbl">Pending orders</span>
  </a>
  <div class="card">
    <span class="num"><?= h(peso($revenue)) ?></span><span class="lbl">Revenue</span>
    <span class="sub">completed orders · <?= h(peso($pipeline)) ?> in pipeline</span>
  </div>
  <a class="card" href="customers.php" style="text-decoration:none">
    <span class="num"><?= $customers ?></span><span class="lbl">Customers</span>
  </a>
  <a class="card" href="messages.php?read=unread" style="text-decoration:none">
    <span class="num"><?= $unread ?></span><span class="lbl">Unread messages</span>
  </a>
</div>

<h2>Latest orders</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Placed</th><th></th></tr></thead>
    <tbody>
    <?php if (!$latest): ?>
      <tr><td colspan="6" class="empty">No orders yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($latest as $o): ?>
      <tr>
        <td>#<?= (int)$o['id'] ?></td>
        <td><?= h($o['first_name'] . ' ' . $o['last_name']) ?><br><span class="muted"><?= h($o['email']) ?></span></td>
        <td><?= h(peso($o['total'])) ?></td>
        <td><span class="badge <?= h($o['status']) ?>"><?= h(ORDER_STATUSES[$o['status']] ?? $o['status']) ?></span></td>
        <td><?= h(date('M j, Y g:ia', strtotime($o['created_at']))) ?></td>
        <td class="actions"><a class="btn sm alt" href="order_view.php?id=<?= (int)$o['id'] ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php admin_footer();

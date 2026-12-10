<?php
require __DIR__ . '/_init.php';

/* ---------- POST: update status / delete cancelled ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = str_in($_POST, 'action', 20);
    $id     = (int)($_POST['id'] ?? 0);
    $back   = 'orders.php' . (($qs = safe_back((string)($_POST['back'] ?? ''))) !== '' ? '?' . $qs : '');

    if ($action === 'status') {
        $status = str_in($_POST, 'status', 20);
        if ($id < 1 || !isset(ORDER_STATUSES[$status])) {
            flash('Invalid order or status.', 'err');
        } else {
            try {
                db_query('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);
                flash("Order #$id set to " . ORDER_STATUSES[$status] . '.');
            } catch (PDOException $e) {
                flash("Completed or cancelled orders can't change status.", 'err');
            }
        }
    } elseif ($action === 'delete') {
        // Atomic: only a CANCELLED order is ever removed (items first, because of the foreign key).
        $pdo->beginTransaction();
        try {
            db_query("DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE id = ? AND status = 'cancelled')", [$id]);
            $n = db_query("DELETE FROM orders WHERE id = ? AND status = 'cancelled'", [$id])->rowCount();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        $n ? flash("Order #$id deleted.") : flash('Only cancelled orders can be deleted.', 'err');
    }
    redirect($back);
}

/* ---------- GET: search + filter + pagination ---------- */
$q      = str_in($_GET, 'q', 100);
$status = str_in($_GET, 'status', 20);
if ($status !== '' && !isset(ORDER_STATUSES[$status])) $status = '';

$where = [];
$args  = [];
if ($status !== '') {
    $where[] = 'o.status = ?';
    $args[]  = $status;
}
if ($q !== '') {
    $needle = ltrim($q, '#');
    $or = [
        "u.first_name LIKE ? ESCAPE '!'",
        "u.last_name LIKE ? ESCAPE '!'",
        "u.email LIKE ? ESCAPE '!'",
        "CONCAT(u.first_name, ' ', u.last_name) LIKE ? ESCAPE '!'",
    ];
    array_push($args, like($q), like($q), like($q), like($q));
    if (ctype_digit($needle)) {
        $or[]   = 'o.id = ?';
        $args[] = (int)$needle;
    }
    $where[] = '(' . implode(' OR ', $or) . ')';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)db_query("SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id $whereSql", $args)->fetchColumn();
$p     = paginate($total);
$rows  = db_query(
    "SELECT o.id, o.total, o.status, o.created_at, u.first_name, u.last_name, u.email
       FROM orders o JOIN users u ON u.id = o.user_id
       $whereSql
      ORDER BY o.created_at DESC, o.id DESC
      LIMIT ? OFFSET ?",
    array_merge($args, [$p['per'], $p['offset']])
)->fetchAll();

$params = array_filter(['q' => $q, 'status' => $status], fn($v) => $v !== '');
$back   = http_build_query(array_merge($params, $p['page'] > 1 ? ['page' => $p['page']] : []));

admin_header('Orders', 'orders');
?>
<form class="toolbar" method="get">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Search order #, name or email…" maxlength="100" style="min-width:260px">
  <select name="status">
    <option value="">All statuses</option>
    <?php foreach (ORDER_STATUSES as $k => $label): ?>
      <option value="<?= h($k) ?>" <?= $k === $status ? 'selected' : '' ?>><?= h($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filter</button>
  <?php if ($params): ?><a class="btn alt" href="orders.php">Reset</a><?php endif; ?>
  <span class="muted"><?= $total ?> order<?= $total === 1 ? '' : 's' ?></span>
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Placed</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="6" class="empty">No orders match.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $o): ?>
      <?php $isLocked = in_array(strtolower((string)$o['status']), ['completed', 'cancelled'], true); ?>
      <tr>
        <td>#<?= (int)$o['id'] ?></td>
        <td><?= h($o['first_name'] . ' ' . $o['last_name']) ?><br><span class="muted"><?= h($o['email']) ?></span></td>
        <td><?= h(peso($o['total'])) ?></td>
        <td>
          <?php if ($isLocked): ?>
            <span class="badge <?= h($o['status']) ?>"><?= h(ORDER_STATUSES[$o['status']] ?? $o['status']) ?></span>
          <?php else: ?>
            <form method="post" class="inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
              <input type="hidden" name="back" value="<?= h($back) ?>">
              <select name="status" onchange="this.form.submit()" aria-label="Status for order <?= (int)$o['id'] ?>">
                <?php foreach (ORDER_STATUSES as $k => $label): ?>
                  <option value="<?= h($k) ?>" <?= $k === $o['status'] ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
              </select>
              <noscript><button class="btn sm" type="submit">Save</button></noscript>
            </form>
          <?php endif; ?>
        </td>
        <td><?= h(date('M j, Y g:ia', strtotime($o['created_at']))) ?></td>
        <td class="actions">
          <a class="btn sm alt" href="order_view.php?id=<?= (int)$o['id'] ?>">Details</a>
          <?php if ($o['status'] === 'cancelled'): ?>
            <form method="post" onsubmit="return confirm('Permanently delete order #<?= (int)$o['id'] ?>?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
              <input type="hidden" name="back" value="<?= h($back) ?>">
              <button class="btn sm danger" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?= pager($p, $params) ?>
<?php admin_footer();

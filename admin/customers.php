<?php
require __DIR__ . '/_init.php';

/* ---------- POST: activate / deactivate / delete ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = str_in($_POST, 'action', 20);
    $id     = (int)($_POST['id'] ?? 0);
    $back   = 'customers.php' . (($qs = safe_back((string)($_POST['back'] ?? ''))) !== '' ? '?' . $qs : '');

    if ($action === 'toggle' && $id > 0) {
        $to = (int)($_POST['to'] ?? 0) === 1 ? 1 : 0;
        db_query('UPDATE users SET is_active = ? WHERE id = ?', [$to, $id]);
        flash($to ? 'Customer activated.' : 'Customer deactivated — they can no longer log in.');
    } elseif ($action === 'delete' && $id > 0) {
        // Single statement: only deletes when the customer has no orders at all.
        $n = db_query(
            'DELETE FROM users WHERE id = ? AND NOT EXISTS (SELECT 1 FROM orders WHERE orders.user_id = users.id)',
            [$id]
        )->rowCount();
        $n ? flash('Customer deleted.')
           : flash('This customer has orders and cannot be deleted. Deactivate them instead.', 'err');
    }
    redirect($back);
}

/* ---------- GET: list ---------- */
$q = str_in($_GET, 'q', 100);
$f = str_in($_GET, 'state', 10);           // '', active, inactive
if (!in_array($f, ['active', 'inactive'], true)) $f = '';

$where = [];
$args  = [];
if ($q !== '') {
    $where[] = "(u.first_name LIKE ? ESCAPE '!' OR u.last_name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!'
                 OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? ESCAPE '!')";
    array_push($args, like($q), like($q), like($q), like($q));
}
if ($f !== '') {
    $where[] = 'u.is_active = ?';
    $args[]  = $f === 'active' ? 1 : 0;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)db_query("SELECT COUNT(*) FROM users u $whereSql", $args)->fetchColumn();
$p     = paginate($total);
$rows  = db_query(
    "SELECT u.id, u.first_name, u.last_name, u.email, u.is_active, u.created_at,
            (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count
       FROM users u $whereSql
      ORDER BY u.created_at DESC, u.id DESC
      LIMIT ? OFFSET ?",
    array_merge($args, [$p['per'], $p['offset']])
)->fetchAll();

$params = array_filter(['q' => $q, 'state' => $f], fn($v) => $v !== '');
$back   = http_build_query(array_merge($params, $p['page'] > 1 ? ['page' => $p['page']] : []));

admin_header('Customers', 'customers');
?>
<form class="toolbar" method="get">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Search name or email…" maxlength="100" style="min-width:260px">
  <select name="state">
    <option value="">All customers</option>
    <option value="active"   <?= $f === 'active' ? 'selected' : '' ?>>Active</option>
    <option value="inactive" <?= $f === 'inactive' ? 'selected' : '' ?>>Inactive</option>
  </select>
  <button class="btn" type="submit">Search</button>
  <?php if ($params): ?><a class="btn alt" href="customers.php">Reset</a><?php endif; ?>
  <span class="muted"><?= $total ?> customer<?= $total === 1 ? '' : 's' ?></span>
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Orders</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">No customers match.</td></tr><?php endif; ?>
    <?php foreach ($rows as $u): $active = (int)$u['is_active'] === 1; $n = (int)$u['order_count']; ?>
      <tr>
        <td><?= h($u['first_name'] . ' ' . $u['last_name']) ?></td>
        <td><?= h($u['email']) ?></td>
        <td><a href="orders.php?q=<?= h(urlencode($u['email'])) ?>"><?= $n ?></a></td>
        <td><span class="badge <?= $active ? 'on' : 'off' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
        <td><?= h(date('M j, Y', strtotime($u['created_at']))) ?></td>
        <td class="actions">
          <a class="btn sm alt" href="customer_edit.php?id=<?= (int)$u['id'] ?>">Edit</a>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="hidden" name="to" value="<?= $active ? 0 : 1 ?>">
            <input type="hidden" name="back" value="<?= h($back) ?>">
            <button class="btn sm alt" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button>
          </form>
          <form method="post" onsubmit="return confirm('Delete this customer permanently?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="hidden" name="back" value="<?= h($back) ?>">
            <button class="btn sm danger" type="submit" <?= $n > 0 ? 'disabled title="Has orders — deactivate instead"' : '' ?>>Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?= pager($p, $params) ?>
<?php admin_footer();

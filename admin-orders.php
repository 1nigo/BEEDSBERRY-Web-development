<?php
require __DIR__.'/config.php';
require_admin_login();

$allowed = ['pending', 'confirmed', 'in_production', 'ready', 'completed'];

// Process order status updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $st = $_POST['status'] ?? '';

    if (in_array($st, $allowed, true)) {
        $q = $pdo->prepare('UPDATE orders SET status=? WHERE id=?');
        $q->execute([$st, $id]);
    }

    header('Location: admin-orders.php?updated=1');
    exit;
}

// Search and filter orders.
$q = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? 'all';

$where = [];
$args = [];

if ($q !== '') {
    $where[] = '(CAST(o.id AS CHAR) LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
    array_push($args, "%$q%", "%$q%", "%$q%");
}

if (in_array($filter, $allowed, true)) {
    $where[] = 'o.status=?';
    $args[] = $filter;
}

$sql = 'SELECT o.*,u.first_name,u.last_name
        FROM orders o
        JOIN users u ON u.id=o.user_id'
        . ($where ? ' WHERE '.implode(' AND ', $where) : '')
        . ' ORDER BY o.created_at DESC';

$s = $pdo->prepare($sql);
$s->execute($args);
$rows = $s->fetchAll();

include __DIR__.'/includes/admin_head.php';
?>

<h1>Order Management</h1>
<p class="muted">Review customer orders and keep every handmade piece on track.</p>

<?php if (isset($_GET['updated'])): ?>
    <p class="notice" role="status">Order status updated successfully.</p>
<?php endif; ?>

<form class="toolbar admin-order-toolbar" method="get">
    <input
        name="q"
        value="<?=htmlspecialchars($q, ENT_QUOTES, 'UTF-8')?>"
        placeholder="⌕ Search orders..."
    >

    <select name="status">
        <option value="all">All Status</option>

        <?php foreach ($allowed as $st): ?>
            <option value="<?=$st?>" <?=$filter===$st?'selected':''?>>
                <?=ucwords(str_replace('_', ' ', $st))?>
            </option>
        <?php endforeach; ?>
    </select>

    <button class="pink-button" type="submit">Search</button>
</form>

<section class="panel table-scroll">
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!$rows): ?>
                <tr>
                    <td colspan="5">No orders found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $o): ?>
                    <tr>
                        <td>#ORD-<?=str_pad((string)$o['id'], 3, '0', STR_PAD_LEFT)?></td>

                        <td>
                            <?=htmlspecialchars($o['first_name'].' '.$o['last_name'], ENT_QUOTES, 'UTF-8')?>
                        </td>

                        <td>₱<?=number_format((float)$o['total'], 2)?></td>

                        <td>
                            <span class="status-pill status-<?=htmlspecialchars(str_replace('_', '-', $o['status']), ENT_QUOTES, 'UTF-8')?>">
                                <?=htmlspecialchars(ucwords(str_replace('_', ' ', $o['status'])), ENT_QUOTES, 'UTF-8')?>
                            </span>
                        </td>

                        <td>
                            <a href="admin-order-details.php?id=<?=(int)$o['id']?>">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php include __DIR__.'/includes/admin_foot.php'; ?>

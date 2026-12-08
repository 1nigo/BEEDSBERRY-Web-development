
<?php
require __DIR__ . '/config.php';
require_admin_login();

$orders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pending = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$revenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='completed'")->fetchColumn();
$customers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

$latest = $pdo->query('
    SELECT o.id, o.total, o.status, o.created_at, u.first_name, u.last_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
    LIMIT 5
')->fetchAll();

include __DIR__ . '/includes/admin_head.php';
?>

<header class="admin-page-heading">
    <div>
        <p class="eyebrow">YOUR SHOP AT A GLANCE</p>
        <h1>Welcome back ♡</h1>
        <p class="muted">Here is the essential activity in your BeedsBerry shop.</p>
    </div>
    <a class="pink-button" href="admin-orders.php">View Orders</a>
</header>

<div class="admin-stats admin-dashboard-stats">
    <a class="stat-card" href="admin-orders.php">
        <span>🛒 Total Orders</span>
        <strong><?= $orders ?></strong>
        <small>All customer orders</small>
    </a>

    <a class="stat-card" href="admin-orders.php?status=pending">
        <span>♡ Pending Orders</span>
        <strong><?= $pending ?></strong>
        <small>Need your attention</small>
    </a>

    <a class="stat-card" href="admin-customers.php">
        <span>♙ Customers</span>
        <strong><?= $customers ?></strong>
        <small>Registered customers</small>
    </a>

    <div class="stat-card">
        <span>₱ Completed Revenue</span>
        <strong>₱<?= number_format($revenue, 2) ?></strong>
        <small>From completed orders</small>
    </div>
</div>

<section class="panel dashboard-latest-orders">
    <div class="panel-head">
        <div>
            <h2>Recent Orders</h2>
            <p class="muted">The five most recent customer orders.</p>
        </div>
        <a href="admin-orders.php">See all orders →</a>
    </div>

    <?php if (!$latest): ?>
        <div class="admin-empty-state">
            <span>♡</span>
            <h3>No orders yet</h3>
            <p>New customer orders will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latest as $o): ?>
                        <tr>
                            <td>#ORD-<?= str_pad((string)$o['id'], 3, '0', STR_PAD_LEFT) ?></td>
                            <td><?= htmlspecialchars($o['first_name'] . ' ' . $o['last_name']) ?></td>
                            <td>₱<?= number_format((float)$o['total'], 2) ?></td>
                            <td>
                                <span class="status-pill status-<?= htmlspecialchars(str_replace('_', '-', $o['status'])) ?>">
                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $o['status']))) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars(date('M j, Y', strtotime($o['created_at']))) ?></td>
                            <td>
                                <a class="btn-soft" href="admin-order-details.php?id=<?= (int)$o['id'] ?>">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="admin-quick-links">
    <a href="admin-products.php">
        <span>✿</span>
        <strong>Manage Products</strong>
        <small>Update prices, photos, and visibility</small>
    </a>

    <a href="admin-messages.php">
        <span>✉</span>
        <strong>Customer Messages</strong>
        <small>Read questions and feedback</small>
    </a>

    <a href="admin-customers.php">
        <span>♧</span>
        <strong>Customer List</strong>
        <small>View registered customers</small>
    </a>
</div>

<?php include __DIR__ . '/includes/admin_foot.php'; ?>

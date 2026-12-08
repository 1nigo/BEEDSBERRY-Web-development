<?php
<<<<<<< HEAD
require __DIR__.'/config.php'; require_admin_login();
$orders=(int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pending=(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$revenue=(float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='completed'")->fetchColumn();
$customers=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$latest=$pdo->query('SELECT o.id,o.total,o.status,o.created_at,u.first_name,u.last_name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 5')->fetchAll();
include __DIR__.'/includes/admin_head.php';
?>
<header class="admin-page-heading"><div><p class="eyebrow">YOUR SHOP AT A GLANCE</p><h1>Welcome back ♡</h1><p class="muted">Here is the essential activity in your BeedsBerry shop.</p></div><a class="pink-button" href="admin-orders.php">View Orders</a></header>
<div class="admin-stats admin-dashboard-stats">
  <a class="stat-card" href="admin-orders.php"><span>🛒 Total Orders</span><strong><?=$orders?></strong><small>All customer orders</small></a>
  <a class="stat-card" href="admin-orders.php?status=pending"><span>♡ Pending Orders</span><strong><?=$pending?></strong><small>Need your attention</small></a>
  <a class="stat-card" href="admin-customers.php"><span>♙ Customers</span><strong><?=$customers?></strong><small>Registered customers</small></a>
  <div class="stat-card"><span>₱ Completed Revenue</span><strong>₱<?=number_format($revenue,2)?></strong><small>From completed orders</small></div>
</div>
<section class="panel dashboard-latest-orders"><div class="panel-head"><div><h2>Recent Orders</h2><p class="muted">The five most recent customer orders.</p></div><a href="admin-orders.php">See all orders →</a></div>
  <?php if(!$latest): ?><div class="admin-empty-state"><span>♡</span><h3>No orders yet</h3><p>New customer orders will appear here.</p></div>
  <?php else: ?><div class="table-scroll"><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody><?php foreach($latest as $o): ?><tr><td>#ORD-<?=str_pad((string)$o['id'],3,'0',STR_PAD_LEFT)?></td><td><?=htmlspecialchars($o['first_name'].' '.$o['last_name'])?></td><td>₱<?=number_format((float)$o['total'],2)?></td><td><span class="status-pill status-<?=htmlspecialchars(str_replace('_','-',$o['status']))?>"><?=htmlspecialchars(ucwords(str_replace('_',' ',$o['status'])))?></span></td><td><?=htmlspecialchars(date('M j, Y',strtotime($o['created_at'])))?></td><td><a class="btn-soft" href="admin-order-details.php?id=<?=(int)$o['id']?>">Details</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<div class="admin-quick-links"><a href="admin-products.php"><span>✿</span><strong>Manage Products</strong><small>Update prices, photos, and visibility</small></a><a href="admin-messages.php"><span>✉</span><strong>Customer Messages</strong><small>Read questions and feedback</small></a><a href="admin-customers.php"><span>♧</span><strong>Customer List</strong><small>View registered customers</small></a></div>
<?php include __DIR__.'/includes/admin_foot.php'; ?>
=======
require __DIR__ . '/config.php';
require_admin();

$statTotal = (int)$pdo->query('SELECT COUNT(*) AS c FROM messages')->fetch()['c'];
$statToday = (int)$pdo->query('SELECT COUNT(*) AS c FROM messages WHERE DATE(created_at) = CURDATE()')->fetch()['c'];

$topRow = $pdo->query(
    'SELECT concern, COUNT(*) AS c FROM messages GROUP BY concern ORDER BY c DESC LIMIT 1'
)->fetch();
$statTop = $topRow ? $topRow['concern'] : '—';

$messages = $pdo->query('SELECT * FROM messages ORDER BY created_at DESC')->fetchAll();

function concern_class(string $concern): string {
    return match ($concern) {
        'Custom Order'    => 'custom-order',
        'Bulk Order'      => 'bulk-order',
        'Product Inquiry' => 'product-inquiry',
        'Complaint'       => 'complaint',
        default           => 'other',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Dashboard</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>
  <?php $activePage = ''; include __DIR__ . '/includes/header.php'; ?>

  <div class="dashboard-wrap">
    <div class="dashboard-title">
      <h2>Your Cozy Corner.ᐟ</h2>
      <p>Every message from your customers, all in one sweet spot 🍓</p>
    </div>

    <div class="dashboard-stats">
      <div class="stat-card">
        <span class="stat-number" id="statTotal"><?= $statTotal ?></span>
        <span class="stat-label">Total Messages</span>
      </div>
      <div class="stat-card">
        <span class="stat-number" id="statToday"><?= $statToday ?></span>
        <span class="stat-label">New Today</span>
      </div>
      <div class="stat-card">
        <span class="stat-number" id="statTop"><?= htmlspecialchars($statTop) ?></span>
        <span class="stat-label">Top Concern</span>
      </div>
    </div>

    <div class="dashboard-toolbar">
      <input type="text" id="searchInput" placeholder="Search by name, email, or message...">
      <select id="filterConcern">
        <option value="">All Concerns</option>
        <option value="Product Inquiry">Product Inquiry</option>
        <option value="Custom Order">Custom Order</option>
        <option value="Bulk Order">Bulk Order</option>
        <option value="Complaint">Complaint / Feedback</option>
        <option value="Other">Other</option>
      </select>
      <form action="clear_messages.php" method="POST" onsubmit="return confirm('Delete ALL messages? This cannot be undone.');">
        <?= csrf_field() ?>
        <button type="submit" class="btn-clear-all" id="clearAllBtn">Clear All ᐟ.</button>
      </form>
    </div>

    <div id="messageGrid" class="message-grid">
      <?php foreach ($messages as $m): ?>
        <div class="message-card"
             data-name="<?= htmlspecialchars(strtolower($m['first_name'] . ' ' . $m['last_name'])) ?>"
             data-email="<?= htmlspecialchars(strtolower($m['email'])) ?>"
             data-message="<?= htmlspecialchars(strtolower($m['message'])) ?>"
             data-concern="<?= htmlspecialchars($m['concern']) ?>">
          <span class="msg-badge <?= concern_class($m['concern']) ?>"><?= htmlspecialchars($m['concern']) ?></span>
          <p class="msg-name"><?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?></p>
          <p class="msg-email"><?= htmlspecialchars($m['email']) ?></p>
          <p class="msg-text"><?= htmlspecialchars($m['message']) ?></p>
          <div class="msg-footer">
            <span><?= htmlspecialchars(date('M j, Y g:ia', strtotime($m['created_at']))) ?></span>
            <form action="delete_message.php" method="POST" onsubmit="return confirm('Delete this message?');">
              <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <?= csrf_field() ?>
              <button type="submit" class="msg-delete">Delete</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div id="emptyState" class="empty-state" style="<?= $messages ? 'display:none;' : '' ?>">
      <span class="empty-emoji">🍓</span>
      <strong>No messages yet!</strong>
      <p>Once a customer fills out the Contact form, it'll show up right here.</p>
    </div>

    <p class="dashboard-note">
    Signed in as <?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?> ·
    <form action="logout.php" method="POST" style="display:inline;">
    <?= csrf_field() ?>
    <input type="hidden" name="portal" value="admin">
    <button type="submit" style="color:#a85a7b; background:none; border:none; cursor:pointer;">Log out</button>
</form>
</p>
  </div>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
  <script>
   
    const grid = document.getElementById('messageGrid');
    const cards = Array.from(grid.querySelectorAll('.message-card'));
    const emptyState = document.getElementById('emptyState');
    const searchInput = document.getElementById('searchInput');
    const filterConcern = document.getElementById('filterConcern');

    function applyFilters() {
      const q = searchInput.value.trim().toLowerCase();
      const concern = filterConcern.value;
      let visibleCount = 0;

      cards.forEach(card => {
        const matchesQuery = !q ||
          card.dataset.name.includes(q) ||
          card.dataset.email.includes(q) ||
          card.dataset.message.includes(q);
        const matchesConcern = !concern || card.dataset.concern === concern;
        const show = matchesQuery && matchesConcern;
        card.style.display = show ? '' : 'none';
        if (show) visibleCount++;
      });

    }

    searchInput.addEventListener('input', applyFilters);
    filterConcern.addEventListener('change', applyFilters);
  </script>
</body>
</html>
>>>>>>> Gege

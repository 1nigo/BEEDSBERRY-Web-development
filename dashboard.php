<?php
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

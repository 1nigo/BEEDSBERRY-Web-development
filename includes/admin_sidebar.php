<?php
/**
 * Admin navigation (the sidebar on desktop, a dropdown panel on phones).
 * To add a page, add one line to $adminLinks: [file, icon, label, [files that should highlight it]].
 * Expects $currentAdminPage and $adminName from admin_head.php.
 */
$adminLinks = [
    ['dashboard.php',      '▦', 'Dashboard',      ['dashboard.php']],
    ['admin-orders.php',   '▤', 'Orders',         ['admin-orders.php', 'admin-order-details.php']],
    ['admin-customers.php','♧', 'Customers',      ['admin-customers.php']],
    ['admin-products.php', '✿', 'Products',       ['admin-products.php']],
    ['admin-messages.php', '✉', 'Messages',       ['admin-messages.php']],
    ['admin-accounts.php', '♙', 'Admin Accounts', ['admin-accounts.php']],
];
?>
<aside class="adm-side" id="adm-nav" aria-label="Admin navigation">
  <div class="adm-side-user">
    <span class="adm-avatar" aria-hidden="true">♡</span>
    <span class="adm-user-text"><strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong><small>Administrator</small></span>
  </div>
  <ul class="adm-links">
    <?php foreach ($adminLinks as [$href, $icon, $label, $pages]): $on = in_array($currentAdminPage, $pages, true); ?>
      <li><a href="<?= $href ?>" class="<?= $on ? 'active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>><span class="adm-icon" aria-hidden="true"><?= $icon ?></span><span class="adm-label"><?= $label ?></span></a></li>
    <?php endforeach; ?>
    <li class="adm-only-mobile"><a href="logout.php" class="adm-logout-link"><span class="adm-icon" aria-hidden="true">↪</span><span class="adm-label">Log out</span></a></li>
  </ul>
</aside>

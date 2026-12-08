
<?php
/**
 * Admin navigation (desktop sidebar and mobile dropdown).
 * Expects $currentAdminPage and $adminName from admin_head.php.
 */

$adminLinks = [
    ['dashboard.php',       '▦', 'Dashboard',      ['dashboard.php']],
    ['admin-orders.php',    '▤', 'Orders',         ['admin-orders.php', 'admin-order-details.php']],
    ['admin-customers.php', '♧', 'Customers',      ['admin-customers.php']],
    ['admin-products.php',  '✿', 'Products',       ['admin-products.php']],
    ['admin-messages.php',  '✉', 'Messages',       ['admin-messages.php']],
    ['admin-accounts.php',  '♙', 'Admin Accounts', ['admin-accounts.php']],
];
?>

<aside class="adm-side" id="adm-nav" aria-label="Admin navigation">

  <div class="adm-side-user">
    <span class="adm-avatar" aria-hidden="true">♡</span>
    <span class="adm-user-text">
      <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
      <small>Administrator</small>
    </span>
  </div>

  <ul class="adm-links">

    <?php foreach ($adminLinks as [$href, $icon, $label, $pages]):
        $on = in_array($currentAdminPage, $pages, true);
    ?>
      <li>
        <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
           class="<?= $on ? 'active' : '' ?>"
           <?= $on ? 'aria-current="page"' : '' ?>>

          <span class="adm-icon" aria-hidden="true">
            <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>
          </span>

          <span class="adm-label">
            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
          </span>

        </a>
      </li>
    <?php endforeach; ?>

    <li class="adm-only-mobile">
      <form action="logout.php" method="POST" class="adm-logout-form">
        <?= csrf_field() ?>
        <input type="hidden" name="portal" value="admin">

        <button type="submit" class="adm-logout-link">
          <span class="adm-icon" aria-hidden="true">↪</span>
          <span class="adm-label">Log out</span>
        </button>
      </form>
    </li>

  </ul>
</aside>

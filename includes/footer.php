<?php
?>
<footer>
  © 2026 Beedsberry | Handmade with love 🍓.ᐟ
  <?php if (!empty($footerLink)): ?>
    &nbsp;·&nbsp; <a href="<?= htmlspecialchars($footerLink['href']) ?>" style="color:#c9a8b8;"><?= htmlspecialchars($footerLink['label']) ?></a>
  <?php endif; ?>
</footer>

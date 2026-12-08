<<<<<<< HEAD
=======

>>>>>>> Gege
<?php
?>
<footer>
  © 2026 Beedsberry | Handmade with love 🍓.ᐟ
  <?php if (!empty($footerLink)): ?>
<<<<<<< HEAD
    &nbsp;·&nbsp; <a href="<?= htmlspecialchars($footerLink['href']) ?>" class="footer-link"><?= htmlspecialchars($footerLink['label']) ?></a>
=======
    &nbsp;·&nbsp;
    <form action="<?= htmlspecialchars($footerLink['href']) ?>" method="POST" style="display: inline;">
      <?= csrf_field() ?>
      <button type="submit" class="footer-link">
        <?= htmlspecialchars($footerLink['label']) ?>
      </button>
    </form>
>>>>>>> Gege
  <?php endif; ?>
</footer>

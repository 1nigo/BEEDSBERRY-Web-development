
<?php
?>
<footer>
    © 2026 Beedsberry | Handmade with love 🍓.ᐟ
    <?php if (!empty($footerLink)): ?>
        &nbsp;·&nbsp;
        <form action="<?= htmlspecialchars($footerLink['href'], ENT_QUOTES, 'UTF-8') ?>" method="POST" style="display: inline;">
            <?= csrf_field() ?>
            <button type="submit" class="footer-link">
                <?= htmlspecialchars($footerLink['label'], ENT_QUOTES, 'UTF-8') ?>
            </button>
        </form>
    <?php endif; ?>
</footer>

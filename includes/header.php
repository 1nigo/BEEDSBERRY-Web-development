
<?php
if (!isset($activePage)) {
    $activePage = '';
}

$isCustomer = !empty($_SESSION['user_id']);

$navItems = [
    ['home', 'beedsberryHome.php', '⌂', 'Home'],
    ['about', 'about.php', '♡', 'About'],
    ['contact', 'contact.php', '✉', 'Contact'],
    ['products', 'products.php', '✿', 'Products'],
];
?>

<header class="site-header">
    <a class="brand-link" href="beedsberryHome.php" aria-label="BeedsBerry home">
        <img src="image/namelogo.jpg" alt="BeedsBerry">
    </a>
</header>

<div class="customer-navigation-wrap">

    <button class="nav-toggle"
            type="button"
            aria-expanded="false"
            aria-controls="primary-navigation"
            aria-label="Open navigation menu">
        <span class="nav-toggle-icon" aria-hidden="true">☰</span>
        <span>Menu</span>
    </button>

    <nav class="site-nav" id="primary-navigation" aria-label="Main navigation">

        <?php foreach ($navItems as [$key, $href, $icon, $label]): ?>
            <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
               class="nav-item <?= $activePage === $key ? 'active' : '' ?>"
               <?= $activePage === $key ? 'aria-current="page"' : '' ?>>

                <span class="nav-icon" aria-hidden="true">
                    <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>
                </span>

                <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>

        <?php if ($isCustomer): ?>

            <a href="profile.php"
               class="nav-item <?= $activePage === 'profile' ? 'active' : '' ?>"
               <?= $activePage === 'profile' ? 'aria-current="page"' : '' ?>>

                <span class="nav-icon" aria-hidden="true">♡</span>
                <span>Profile</span>
            </a>

            <form action="logout.php" method="POST" class="nav-logout-form">
                <?= csrf_field() ?>
                <input type="hidden" name="portal" value="customer">

                <button type="submit" class="nav-item nav-logout">
                    <span class="nav-icon" aria-hidden="true">↪</span>
                    <span>Log out</span>
                </button>
            </form>

        <?php else: ?>

            <a href="custlogin.php" class="nav-item nav-login">
                <span class="nav-icon" aria-hidden="true">♙</span>
                <span>Login</span>
            </a>

            <a href="custsignup.php" class="nav-item nav-signup">
                <span class="nav-icon" aria-hidden="true">＋</span>
                <span>Sign Up</span>
            </a>

        <?php endif; ?>

    </nav>
</div>

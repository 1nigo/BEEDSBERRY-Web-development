<?php
// includes/header.php
$activePage = $activePage ?? '';
?>
<header class="site-header">
  <div class="nav-container">
    <a href="beedsberryHome.php" class="logo">Beedsberry 🍓</a>
    <nav class="main-nav">
      <a href="beedsberryHome.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
      <a href="products.php" class="<?= $activePage === 'products' ? 'active' : '' ?>">Series</a>
      <a href="about.php" class="<?= $activePage === 'about' ? 'active' : '' ?>">About</a>
      <a href="contact.php" class="<?= $activePage === 'contact' ? 'active' : '' ?>">Contact</a>

      <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="shop.php" class="<?= $activePage === 'shop' ? 'active' : '' ?>">Shop</a>
        <a href="my_orders.php" class="<?= $activePage === 'account' ? 'active' : '' ?>">My Orders</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="custlogin.php" class="<?= $activePage === 'login' ? 'active' : '' ?>">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
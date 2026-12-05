<?php

if (!isset($activePage)) { $activePage = ''; }

function nav_link(string $key, string $href, string $label, string $activePage): string {
    $text = $key === $activePage ? "ʚ {$label} ɞ" : $label;
    return '<a href="' . htmlspecialchars($href) . '">' . htmlspecialchars($text) . '</a>';
}
?>
<header>
  <img src="image/namelogo.jpg" alt="Beedsberry Logo">
</header>

<nav>
   <span>ʚ-------------------</span>
  <?= nav_link('home', 'beedsberryHome.php', 'Home', $activePage) ?>
  <?= nav_link('about', 'about.php', 'About', $activePage) ?>
  <?= nav_link('contact', 'contact.php', 'Contact', $activePage) ?>
  <?= nav_link('products', 'products.php', 'Products & Services', $activePage) ?>
  <span>-------------------ɞ</span>
</nav>

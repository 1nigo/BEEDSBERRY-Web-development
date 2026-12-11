<?php
require __DIR__ . '/config.php';
$activePage = 'home';
try {
  $featured = $pdo->query("SELECT * FROM products WHERE is_active=1 ORDER BY id LIMIT 2")->fetchAll();
} catch (Throwable $e) { $featured = []; }

?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BeedsBerry | Handmade with Love</title><link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix"></head><body>
<?php include __DIR__.'/includes/header.php'; ?>
<main class="home-page">
  <section class="home-hero">
    <div class="hero-copy"><span class="eyebrow">♡ &nbsp; HANDMADE WITH LOVE ♡</span><h1>Create Something<br><em>Beautiful</em></h1><p>Discover handmade bead accessories<br>made just for you.</p><a class="pink-button" href="products.php">SHOP NOW&nbsp; →</a></div>
    <div class="hero-image"><img src="image/drive_photos/14_IMG_20250721_224651_558.jpg" alt="Pastel handmade beaded bracelets arranged on soft ivory fabric"><span class="hero-sparkle">✦</span></div>
  </section>
  <section class="home-section">
    <div class="section-title"><span></span><h2>Our Collections</h2><span></span></div>
    <div class="collection-feature-grid">
      <a class="collection-feature" href="products.php"><img src="image/drive_photos/02_pink_holder.jpg" alt="Pastel bead series"><span>Bead Series&nbsp; →</span></a>
      <a class="collection-feature" href="products.php?series=Custom"><img src="image/drive_photos/04_IMG_20261205_005117_216.jpg" alt="Custom letter bead series"><span>Custom Series&nbsp; →</span></a>
    </div>
  </section>
  <section class="home-section featured-section">
    <div class="section-title"><span></span><h2>Featured Products</h2><span></span></div>
    <div class="featured-grid">
      <?php foreach ($featured as $i=>$p): $fallbackImages = ['drive_photos/14_IMG_20250721_224651_558.jpg','drive_photos/10_IMG_20250725_155439_487.jpg']; $candidate = !empty($p['image']) ? basename($p['image']) : ''; $img = ($candidate && is_file(__DIR__.'/image/'.$candidate)) ? $candidate : $fallbackImages[$i % count($fallbackImages)]; ?>
      <article class="featured-card"><img src="image/<?=htmlspecialchars($img)?>" alt="<?=htmlspecialchars($p['name'])?>"><h3><?=htmlspecialchars($p['name'])?></h3><strong>₱<?=number_format((float)$p['price'],0)?></strong><a href="<?= !empty($_SESSION['user_id']) ? 'order.php?series=' . urlencode((string)$p['series']) : 'products.php?series=' . urlencode((string)$p['series']) ?>" class="small-pink-button">View Details&nbsp; →</a></article>
      <?php endforeach; ?>
      <?php if (!$featured): ?><p class="empty-state featured-empty">New handmade products will be featured here soon. ♡</p><?php endif; ?>
    </div>
  </section>
  <section class="love-banner"><span>♡</span><div><h2>Made with love, just for you ♡</h2><p>Explore our handmade creations.</p></div><span class="banner-bow">🎀</span></section>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
<script src="main.js" defer></script></body></html>
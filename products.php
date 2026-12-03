<?php
require __DIR__ . '/config.php';
$activePage = 'products';


$shopNowHref = !empty($_SESSION['user_id']) ? 'shop.php' : 'custsignup.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Series</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

  <div class="main">

    <?php
$seriesList = $pdo->query('SELECT * FROM series WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
foreach (array_chunk($seriesList, 2) as $row): ?>
  <div class="series-row">
    <?php foreach ($row as $s): ?>
      <div class="series-box">
        <div class="series-title"><?= htmlspecialchars($s['display_title']) ?></div>
        <div class="series-gallery">
          <img src="<?= htmlspecialchars($s['image_1']) ?>" alt="<?= htmlspecialchars($s['name']) ?> 1">
          <img src="<?= htmlspecialchars($s['image_2']) ?>" alt="<?= htmlspecialchars($s['name']) ?> 2">
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>

      <div class="series-box">
        <div class="series-title">★ Purple Series ★</div>
        <div class="series-gallery">
          <img src="image/purple1.jpg" alt="Purple Keychain 1">
          <img src="image/purple2.jpg" alt="Purple Keychain 2">
        </div>
      </div>
    </div>

  
    <div class="series-row">
      <div class="series-box">
        <div class="series-title">౿ Blue Series ౿</div>
        <div class="series-gallery">
          <img src="image/blue1.jpg" alt="Blue Keychain 1">
          <img src="image/blue2.jpg" alt="Blue Keychain 2">
        </div>
      </div>

      <div class="series-box">
        <div class="series-title">.ᐟ ꒰ Custom ꒱ .ᐟ</div>
        <div class="series-gallery">
          <img src="image/custom1.jpg" alt="Custom Keychain 1">
          <img src="image/custom2.jpg" alt="Custom Keychain 2">
        </div>
      </div>
    </div>
  </div>

  <div class="shop-now-container">
    <a href="<?= htmlspecialchars($shopNowHref) ?>" class="btn btn-pink">Shop Now .ᐟ</a>
  </div>


<?php $footerLink = ['label' => 'Admin', 'href' => 'login.php']; include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
</body>
</html>

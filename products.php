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

    <div class="series-row">
      <div class="series-box">
        <div class="series-title">۶ৎ Pink Series ۶ৎ</div>
        <div class="series-gallery">
          <img src="image/penk2.jpg" alt="Pink Keychain 1">
          <img src="image/ribbon.jpg" alt="Pink Keychain 2">
        </div>
      </div>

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

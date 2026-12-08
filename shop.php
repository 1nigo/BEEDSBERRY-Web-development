<?php
<<<<<<< HEAD
require __DIR__.'/config.php';
if (empty($_SESSION['user_id'])) { header('Location: custlogin.php'); exit; }
header('Location: products.php');
exit;
=======
require __DIR__ . '/config.php';
require_customer();
$activePage = 'products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Shop</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="main">
    <h2>Hi <?= htmlspecialchars($_SESSION['first_name']) ?>, pick a series to order.ᐟ</h2>

    <div class="series-row">
      <div class="series-box">
        <div class="series-title">۶ৎ Pink Series ۶ৎ</div>
        <div class="series-gallery">
          <img src="image/penk2.jpg" alt="Pink Keychain 1">
          <img src="image/ribbon.jpg" alt="Pink Keychain 2">
        </div>
        <a href="order.php?series=Pink" class="btn btn-pink">Order Pink Series</a>
      </div>

      <div class="series-box">
        <div class="series-title">★ Purple Series ★</div>
        <div class="series-gallery">
          <img src="image/purple1.jpg" alt="Purple Keychain 1">
          <img src="image/purple2.jpg" alt="Purple Keychain 2">
        </div>
        <a href="order.php?series=Purple" class="btn btn-pink">Order Purple Series</a>
      </div>
    </div>

    <div class="series-row">
      <div class="series-box">
        <div class="series-title">౿ Blue Series ౿</div>
        <div class="series-gallery">
          <img src="image/blue1.jpg" alt="Blue Keychain 1">
          <img src="image/blue2.jpg" alt="Blue Keychain 2">
        </div>
        <a href="order.php?series=Blue" class="btn btn-pink">Order Blue Series</a>
      </div>

      <div class="series-box">
        <div class="series-title">.ᐟ ꒰ Custom ꒱ .ᐟ</div>
        <div class="series-gallery">
          <img src="image/custom1.jpg" alt="Custom Keychain 1">
          <img src="image/custom2.jpg" alt="Custom Keychain 2">
        </div>
        <a href="order.php?series=Custom" class="btn btn-pink">Order Custom Series</a>
      </div>
    </div>
  </div>

<?php
$footerLink = ['label' => 'Log out', 'href' => 'logout.php'];
include __DIR__ . '/includes/footer.php';
?>

  <script src="main.js"></script>
</body>
</html>
>>>>>>> Gege

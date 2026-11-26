<?php
require __DIR__ . '/config.php';
$activePage = 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Home</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <link rel="stylesheet" href="style.css">
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

  <div class="main">
    <div class="logo-section">
      <img src="image/logo.jpg" alt="BD Logo">
      <p>sweet charms, berry unique</p>
    </div>

    <div class="gallery">
      <div class="best-buy">BEST BUY.ᐟ</div>
      <img src="image/penkbutterfly.jpg" alt="Keychain 1" width="100">
      <img src="image/blue1.jpg" alt="Keychain 2" width="100">
      <img src="image/penk2.jpg" alt="Keychain 3" width="100">
      <img src="image/ribbon.jpg" alt="Keychain 4">
       <a href="products.php" class="btn btn-pink">See all collection.𐙚</a>

    </div>
  </div>

<?php $footerLink = ['label' => 'Admin', 'href' => 'login.php']; include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
</body>
</html>

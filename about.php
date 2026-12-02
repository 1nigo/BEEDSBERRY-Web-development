#trying if the changes work here in my branch :3

<?php
require __DIR__ . '/config.php';
$activePage = 'about';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | About</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

  <section style="text-align:center; padding:50px; max-width:800px; margin:auto;">
    <h2 style="color:#a85a7b;">About Beedsberry.ᐟ</h2>
    <p style="color:#5a4a4a; font-size:1.1em; line-height:1.8;">
      Beedsberry started as a small business by Judeah Maldecir — her love for handmade charms and colorful beads turned into creative business. 
      Each piece is crafted with care, and the joy of phone personalization.🍓
    </p>

    <p style="color:#5a4a4a; font-size:1.1em; line-height:1.8;">
       Whether it’s a gift or a personal keepsake, Beedsberry charms are made to brighten your day.ᐟ
    </p>
    
  </section>

<?php $footerLink = ['label' => 'Admin', 'href' => 'login.php']; include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
</body>
</html>

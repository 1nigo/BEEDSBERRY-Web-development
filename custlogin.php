<?php
require __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: shop.php');
    exit;
}

$error   = $_GET['error'] ?? '';
$signup  = $_GET['signup'] ?? '';
$flash   = auth_flash_pull();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Login</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>
  <?php $activePage = ''; include __DIR__ . '/includes/header.php'; ?>

  <div class="contact-form-section">
    <div class="contact-form-card">
      <h2>Welcome Back.ᐟ</h2>
      <p class="form-sub">Log in to shop once again :3 🍓</p>

      <?php if ($signup === 'success'): ?>
        <p style="color:#a85a7b; text-align:center; font-weight:bold;">🍓 Account created! Log in below to start shopping.</p>
      <?php elseif ($error === 'invalid'): ?>
        <p style="color:#d1487a; text-align:center; font-weight:bold;">That email or password didn't match our records.</p>
      <?php elseif ($error === 'expired'): ?>
        <p style="color:#d1487a; text-align:center; font-weight:bold;">Your session expired after 30 minutes of inactivity. Please log in again.</p>
      <?php elseif ($error === 'locked'): ?>
        <p style="color:#d1487a; text-align:center; font-weight:bold;"><?= htmlspecialchars($flash ?? 'Too many failed login attempts. Please try again later.') ?></p>
      <?php endif; ?>

      <form id="loginForm" action="process_login.php" method="POST" novalidate>
        <?= csrf_field() ?>
        <?php if (($_GET['redirect'] ?? '') === 'order'): ?>
        <input type="hidden" name="redirect" value="order">
        <?php endif; ?>
        <div class="form-group" id="group-email">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" placeholder="you@gmail.com" required>
          <span class="form-error">Please enter a valid email address.</span>
        </div>

        <div class="form-group" id="group-password">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="••••••••" required>
          <span class="form-error">Please enter your password.</span>
        </div>

        <button type="submit" class="form-submit">Log In ʚɞ</button>
      </form>

    </div>
     <p class="contact-other-ways">Don't have an account? <a href="custsignup.php">Sign up here</a>.ᐟ</p>
  </div>

  <?php $footerLink = ['label' => 'Admin', 'href' => 'login.php']; include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
  <script src="login.js"></script>
</body>
</html>

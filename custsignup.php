<?php
require __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: shop.php');
    exit;
}

$error = $_GET['error'] ?? '';
?>
<<<<<<< HEAD
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>BeedsBerry | Sign Up</title><link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix"></head><body><?php $activePage=''; include __DIR__.'/includes/header.php'; ?><main class="auth-page"><section class="auth-card signup-card"><div class="auth-fruit">🍓</div><h1>Create Your Account ♡</h1><p>Join the BeedsBerry family!</p><?php if ($error === "exists"): ?><p class="error-note">That email already has an account.</p><?php elseif ($error === "invalid"): ?><p class="error-note">Please check your details and password.</p><?php endif;?><form id="signupForm" action="process_signup.php" method="POST"><div class="auth-two"><div><label>First Name</label><input name="firstName" placeholder="First Name" required></div><div><label>Last Name</label><input name="lastName" placeholder="Last Name" required></div></div><label>Email Address</label><input type="email" name="email" placeholder="Email Address" required><label>Password</label><input type="password" name="password" placeholder="Password" minlength="6" required><label>Confirm Password</label><input type="password" name="confirmPassword" placeholder="Confirm Password" minlength="6" required><button class="pink-button full" type="submit">Sign Up ♡</button></form><p class="auth-switch">Already have an account? <a href="custlogin.php">Login</a></p><a class="back-home" href="beedsberryHome.php">← Back to Home</a></section></main><?php include __DIR__.'/includes/footer.php'; ?><script src="main.js" defer></script></body></html>
=======
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Sign Up</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>
  <?php $activePage = ''; include __DIR__ . '/includes/header.php'; ?>

  <div class="contact-form-section">
    <div class="contact-form-card">
      <h2>Let's go shopping.ᐟ</h2>
      <p class="form-sub">Create an account to shop 🍓</p>

      <?php if ($error === 'exists'): ?>
        <p style="color:#d1487a; text-align:center; font-weight:bold;">That email already has an account — try logging in instead.</p>
      <?php elseif ($error === 'invalid'): ?>
        <p style="color:#d1487a; text-align:center; font-weight:bold;">Please check your details — make sure all fields are filled in and your passwords match.</p>
      <?php elseif ($error === 'weak'): ?>
        <p style="color:#d1487a; text-align:center; font-weight:bold;">Your password must be at least 8 characters and include at least one letter and one number.</p>
      <?php endif; ?>

      <form id="signupForm" action="process_signup.php" method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group" id="group-firstName">
            <label for="firstName">First Name</label>
            <input type="text" id="firstName" name="firstName" placeholder="Serena" required>
            <span class="form-error">Please enter your first name.</span>
          </div>

          <div class="form-group" id="group-lastName">
            <label for="lastName">Last Name</label>
            <input type="text" id="lastName" name="lastName" placeholder="Dela Cruz" required>
            <span class="form-error">Please enter your last name.</span>
          </div>
        </div>

        <div class="form-group" id="group-email">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" placeholder="you@gmail.com" required>
          <span class="form-error">Please enter a valid email address.</span>
        </div>

        <div class="form-row">
          <div class="form-group" id="group-password">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" minlength="8" required>
            <span class="form-error">Use 8+ characters with a letter and a number.</span>
          </div>

          <div class="form-group" id="group-confirmPassword">
            <label for="confirmPassword">Confirm Password</label>
            <input type="password" id="confirmPassword" name="confirmPassword" placeholder="••••••••" minlength="8" required>
            <span class="form-error">Passwords do not match.</span>
          </div>
        </div>

        <button type="submit" class="form-submit">Sign Up ʚɞ</button>
      </form>

      <p class="contact-other-ways">Already have an account? <a href="custlogin.php">Log in here</a>.ᐟ</p>
    </div>
  </div>

  <?php $footerLink = ['label' => 'Admin', 'href' => 'login.php']; include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
  <script src="signup.js"></script>
</body>
</html>
>>>>>>> Gege

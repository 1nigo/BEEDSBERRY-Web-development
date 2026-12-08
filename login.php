
<?php
require __DIR__ . '/config.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = $_GET['error'] ?? '';
$flash = auth_flash_pull();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Admin Login</title>
  <link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix">
</head>

<body>
  <?php $activePage = ''; include __DIR__ . '/includes/header.php'; ?>

  <div class="contact-form-section">
    <div class="contact-form-card">
      <h2>Welcome Back.ᐟ</h2>
      <p class="form-sub">Log in to access your cozy dashboard 🍓</p>

      <?php if ($error === 'invalid'): ?>
        <p class="form-error-message" role="alert">That email or password didn't match our records.</p>
      <?php elseif ($error === 'expired'): ?>
        <p class="form-error-message" role="alert">Your session expired after 30 minutes of inactivity. Please log in again.</p>
      <?php elseif ($error === 'locked'): ?>
        <p class="form-error-message" role="alert"><?= htmlspecialchars($flash ?? 'Too many failed login attempts. Please try again later.', ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <form id="loginForm" action="process_admin_login.php" method="POST" novalidate>
    <?= csrf_field() ?>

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

    <p class="contact-other-ways">Need an admin account? Reach out to the shop owner directly — there's no public sign-up for this login.ᐟ</p>
  </div>

  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
  <script src="login.js"></script>
</body>
</html>

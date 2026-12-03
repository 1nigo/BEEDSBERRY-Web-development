<?php
require __DIR__ . '/config.php';
require_customer_login();
$activePage = 'account';

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: custlogin.php');
    exit;
}

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($currentPass === '' || !password_verify($currentPass, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    }
    if (strlen($newPass) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($newPass !== $confirmPass) {
        $errors[] = 'New password and confirmation do not match.';
    }

    if (empty($errors)) {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, $userId]);
        $user['password_hash'] = $newHash;
        $success = 'Password updated successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | My Profile</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="order-wrap">
    <div class="order-card">
      <h2>My Profile 🍓</h2>
      <p class="order-sub"><a href="my_orders.php">View My Orders</a></p>

      <div style="line-height:1.8; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid #f3c6d3;">
        <p><strong>Name:</strong> <?= htmlspecialchars($user['full_name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
      </div>

      <?php if ($success !== ''): ?>
        <div style="background:#e8f5e9; color:#2e7d32; padding:10px 14px; border-radius:10px; margin-bottom:14px; text-align:center; font-weight:bold;">
          <?= htmlspecialchars($success) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div style="background:#ffe6eb; border:1px solid #b23a4e; color:#b23a4e; padding:10px 14px; border-radius:10px; margin-bottom:14px;">
          <?php foreach ($errors as $err): ?>
            <div>• <?= htmlspecialchars($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="profile.php" novalidate>
        <div class="order-field">
          <label for="current_password">Current password</label>
          <input type="password" id="current_password" name="current_password">
        </div>

        <div class="order-field">
          <label for="new_password">New password (min 8 chars)</label>
          <input type="password" id="new_password" name="new_password">
        </div>

        <div class="order-field">
          <label for="confirm_password">Confirm new password</label>
          <input type="password" id="confirm_password" name="confirm_password">
        </div>

        <button type="submit" class="order-submit">Change Password</button>
      </form>
    </div>
  </div>

  <?php $footerLink = ['label' => 'Log out', 'href' => 'logout.php']; include __DIR__ . '/includes/footer.php'; ?>
  <script src="main.js"></script>
</body>
</html>
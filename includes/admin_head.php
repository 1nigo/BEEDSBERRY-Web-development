
<?php
/**
 * ADMIN LAYOUT (top half).
 */
require_once __DIR__ . '/../config.php';
require_admin_login();

$currentAdminPage = basename($_SERVER['PHP_SELF']);
$adminName = $_SESSION['admin_username'] ?? 'Admin';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BeedsBerry Admin</title>
  <script>document.documentElement.classList.add('js');</script>
  <link rel="stylesheet" href="style.css?v=20261206-admin-shell">
</head>
<body class="admin-body">

<a class="adm-skip" href="#admin-content">Skip to content</a>

<header class="adm-bar">
  <a class="adm-brand" href="dashboard.php">
    <img src="image/namelogo.jpg" alt="BeedsBerry">
    <span>Admin</span>
  </a>

  <div class="adm-user">
    <span class="adm-avatar" aria-hidden="true">♡</span>
    <span class="adm-user-text">
      <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
      <small>Administrator</small>
    </span>

    <form action="logout.php" method="POST" class="adm-logout-form">
      <?= csrf_field() ?>
      <input type="hidden" name="portal" value="admin">
      <button type="submit" class="adm-logout">Log out</button>
    </form>
  </div>

  <button class="adm-menu-btn" type="button"
          aria-expanded="false" aria-controls="adm-nav">
    <span class="adm-burger" aria-hidden="true"></span>
    <span class="adm-menu-label">Menu</span>
  </button>
</header>

<div class="adm-layout">
  <?php include __DIR__ . '/admin_sidebar.php'; ?>

  <main class="admin-main" id="admin-content">

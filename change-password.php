<?php
require __DIR__ . '/config.php';
require_customer();
$err = $_GET['error'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Change Password</title>
<link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="account-wrap narrow">
    <h1>Change Password ♡</h1>
    <section class="panel">
        <p class="muted">Keep your BeedsBerry account secure.</p>

        <?php if ($err): ?>
            <p class="error-note">Please check your current password and make sure the new password is at least 8 characters with at least one letter and one number.</p>
        <?php endif; ?>

        <form method="post" action="update-password.php">
            <?= csrf_field() ?>

            <label>Current Password</label>
            <input type="password" name="current_password" required>

            <label>New Password</label>
            <input type="password" name="new_password" minlength="8" required>

            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" minlength="8" required>

            <button class="btn btn-pink" type="submit">Update Password ♡</button>
        </form>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="main.js" defer></script>
</body>
</html>

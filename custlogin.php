
<?php
require __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: products.php');
    exit;
}

$error   = $_GET['error'] ?? '';
$signup  = $_GET['signup'] ?? '';
$flash   = auth_flash_pull();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>BeedsBerry | Login</title>
    <link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix">
</head>
<body>
    <?php $activePage = ''; include __DIR__ . '/includes/header.php'; ?>

    <main class="auth-page">
        <section class="auth-card">
            <div class="auth-fruit">🍓</div>
            <h1>Welcome Back! ♡</h1>
            <p>Log in to your BeedsBerry account</p>

            <?php if ($signup === 'success'): ?>
                <p class="notice">Account created! Log in below.</p>
            <?php elseif ($error === 'invalid'): ?>
                <p class="error-note">Email or password doesn't match our records.</p>
            <?php elseif ($error === 'inactive'): ?>
                <p class="error-note">This account is currently deactivated. Please contact us if you think this is a mistake.</p>
            <?php elseif ($error === 'expired'): ?>
                <p class="error-note">Your session expired after 30 minutes of inactivity. Please log in again.</p>
            <?php elseif ($error === 'locked'): ?>
                <p class="error-note">
                    <?= htmlspecialchars($flash ?? 'Too many failed login attempts. Please try again later.', ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form id="loginForm" action="process_login.php" method="POST">
                <?= csrf_field() ?>

                <?php if (($_GET['redirect'] ?? '') === 'order'): ?>
                    <input type="hidden" name="redirect" value="order">
                <?php endif; ?>

                <label>Email Address</label>
                <input type="email" name="email" placeholder="✉  Email Address" required>

                <label>Password</label>
                <input type="password" name="password" placeholder="♙  Password" required>

                <div class="auth-options">
                    <label class="remember">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="custlogin.php">Forgot password?</a>
                </div>

                <button class="pink-button full" type="submit">Login ♡</button>
            </form>

            <p class="auth-switch">or</p>
            <a class="auth-secondary" href="custsignup.php">Create an Account</a>
            <a class="back-home" href="beedsberryHome.php">← Back to Home</a>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="main.js" defer></script>
    <script src="login.js" defer></script>
</body>
</html>

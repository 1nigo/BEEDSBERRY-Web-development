
<?php
require __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: shop.php');
    exit;
}

$error = $_GET['error'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>BeedsBerry | Sign Up</title>
    <link rel="stylesheet" href="style.css?v=20261206-profile-admin-mobilefix">
</head>
<body>
    <?php $activePage = ''; include __DIR__ . '/includes/header.php'; ?>

    <main class="auth-page">
        <section class="auth-card signup-card">
            <div class="auth-fruit">🍓</div>
            <h1>Create Your Account ♡</h1>
            <p>Join the BeedsBerry family!</p>

            <?php if ($error === 'exists'): ?>
                <p class="error-note">That email already has an account.</p>
            <?php elseif ($error === 'invalid'): ?>
                <p class="error-note">Please check your details. Names can only contain letters, and both passwords must match.</p>
            <?php elseif ($error === 'weak'): ?>
                <p class="error-note">Your password must be at least 8 characters and include at least one letter and one number.</p>
            <?php endif; ?>

            <form id="signupForm" action="process_signup.php" method="POST">
    <?= csrf_field() ?>

                <div class="auth-two">
                    <div>
                        <label>First Name</label>
                        <input type="text" name="firstName" placeholder="First Name" maxlength="100" pattern="[A-Za-zÀ-ÖØ-öø-ÿÑñ][A-Za-zÀ-ÖØ-öø-ÿÑñ .'\-]*" title="Letters only (spaces, hyphens, apostrophes and periods are OK)" required>
                    </div>

                    <div>
                        <label>Last Name</label>
                        <input type="text" name="lastName" placeholder="Last Name" maxlength="100" pattern="[A-Za-zÀ-ÖØ-öø-ÿÑñ][A-Za-zÀ-ÖØ-öø-ÿÑñ .'\-]*" title="Letters only (spaces, hyphens, apostrophes and periods are OK)" required>
                    </div>
                </div>

                <label>Email Address</label>
                <input type="email" name="email" placeholder="Email Address" required>

                <label>Password</label>
                <input type="password" name="password" placeholder="Password" minlength="8" required>

                <label>Confirm Password</label>
                <input type="password" name="confirmPassword" placeholder="Confirm Password" minlength="8" required>

                <button class="pink-button full" type="submit">Sign Up ♡</button>
            </form>

            <p class="auth-switch">
                Already have an account? <a href="custlogin.php">Login</a>
            </p>

            <a class="back-home" href="beedsberryHome.php">← Back to Home</a>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="main.js" defer></script>
    <script src="signup.js" defer></script>
</body>
</html>

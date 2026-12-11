
<?php
require __DIR__ . '/config.php';
require_customer_login();

// Support installations where optional photo columns have not yet been added.
$userColumns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
$hasProfilePhoto = in_array('profile_photo', $userColumns, true);
$hasCoverPhoto = in_array('cover_photo', $userColumns, true);

$photoSelect =
    ($hasProfilePhoto ? 'profile_photo' : 'NULL AS profile_photo') . ', ' .
    ($hasCoverPhoto ? 'cover_photo' : 'NULL AS cover_photo');

$q = $pdo->prepare(
    'SELECT first_name, last_name, email, ' . $photoSelect .
    ' FROM users WHERE id = ?'
);
$q->execute([$_SESSION['user_id']]);
$u = $q->fetch();

if (!$u) {
    auth_destroy_session();
    header('Location: custlogin.php');
    exit;
}

$view = $_GET['view'] ?? 'overview';
$allowedViews = ['overview', 'orders', 'personal', 'password'];

if (!in_array($view, $allowedViews, true)) {
    $view = 'overview';
}

$activePage = $view === 'orders' ? 'orders' : 'profile';

$ordersStmt = $pdo->prepare(
    'SELECT o.*, oi.series, oi.layers, oi.bead_type
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC'
);
$ordersStmt->execute([$_SESSION['user_id']]);
$orders = $ordersStmt->fetchAll();

$csrf = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf;

$saved = $_GET['saved'] ?? '';
$error = $_GET['error'] ?? '';

function bb_order_status_class($status)
{
    return 'status-' . strtolower(str_replace([' ', '_'], '-', (string)$status));
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile | BeedsBerry</title>
    <link rel="stylesheet" href="style.css?v=20261206-profile-mobile-final">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main class="profile-page account-wrap">
<section class="profile-shell">

    <div class="profile-cover">
        <?php if (!empty($u['cover_photo'])): ?>
            <img class="profile-cover-photo"
                 src="<?= htmlspecialchars($u['cover_photo'], ENT_QUOTES, 'UTF-8') ?>"
                 alt="Cover photo">
        <?php endif; ?>

        <label class="photo-change cover-change" for="coverPhotoInput">
            ▧ <span>Change Cover Photo</span>
        </label>

        <input class="visually-hidden"
               id="coverPhotoInput"
               type="file"
               accept="image/jpeg,image/png,image/webp"
               data-photo-kind="cover"
               data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    </div>

    <div class="profile-identity">
        <div class="profile-avatar-wrap">

            <?php if (!empty($u['profile_photo'])): ?>
                <img class="profile-avatar-image"
                     id="profileAvatarPreview"
                     src="<?= htmlspecialchars($u['profile_photo'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="Profile photo">
            <?php else: ?>
                <div class="profile-avatar-image profile-avatar-default"
                     id="profileAvatarPreview"
                     role="img"
                     aria-label="Default pink heart profile picture">
                    <span>♥</span><i>♡</i><i>♥</i>
                </div>
            <?php endif; ?>

            <label class="avatar-camera"
                   for="profilePhotoInput"
                   aria-label="Change profile photo">▣</label>

            <input class="visually-hidden"
                   id="profilePhotoInput"
                   type="file"
                   accept="image/jpeg,image/png,image/webp"
                   data-photo-kind="profile"
                   data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <h1><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></p>

        <label class="photo-change profile-change" for="profilePhotoInput">
            ▧ <span>Change Profile Photo</span>
        </label>

        <p id="photoUploadMessage"
           class="photo-upload-message"
           role="status"
           aria-live="polite">
            <?php if (!$hasProfilePhoto || !$hasCoverPhoto): ?>
                Photo uploads need the profile-photo database migration.
                You can still use your profile and account settings.
            <?php endif; ?>
        </p>
    </div>

    <nav class="profile-tabs" aria-label="Profile sections">

        <a href="profile.php?view=overview"
           data-profile-view="overview"
           class="<?= $view === 'overview' ? 'active' : '' ?>">
            <span>♡</span><b>Profile Overview</b>
        </a>

        <a href="profile.php?view=orders"
           data-profile-view="orders"
           class="<?= $view === 'orders' ? 'active' : '' ?>">
            <span>▤</span><b>My Orders</b>
        </a>

        <a href="profile.php?view=personal"
           data-profile-view="personal"
           class="<?= $view === 'personal' ? 'active' : '' ?>">
            <span>♙</span><b>Personal Information</b>
        </a>

        <a href="profile.php?view=password"
           data-profile-view="password"
           class="<?= $view === 'password' ? 'active' : '' ?>">
            <span>♧</span><b>Change Password</b>
        </a>

        <form action="logout.php" method="POST" class="profile-logout-form">
            <?= csrf_field() ?>
            <input type="hidden" name="portal" value="customer">

            <button type="submit">
                <span>↪</span><b>Log out</b>
            </button>
        </form>

    </nav>

    <div class="profile-content">

        <section class="profile-view <?= $view === 'overview' ? 'is-active' : '' ?>"
                 data-profile-panel="overview"
                 <?= $view !== 'overview' ? 'hidden' : '' ?>>

            <h2>Welcome to Your Profile ♡</h2>
            <p class="profile-intro">
                Use the navigation above to view your orders, update your personal information,
                or change your password.
            </p>
        </section>

        <section class="profile-view <?= $view === 'orders' ? 'is-active' : '' ?>"
                 data-profile-panel="orders"
                 <?= $view !== 'orders' ? 'hidden' : '' ?>>

            <div class="profile-view-heading">
                <div>
                    <h2>My Orders</h2>
                    <p>Track your BeedsBerry purchases and order status.</p>
                </div>
                <a class="text-back" href="profile.php?view=overview"
                   data-profile-view="overview">← Profile Overview</a>
            </div>

            <?php if (!$orders): ?>
                <div class="empty-orders panel">
                    <h3>No orders yet ♡</h3>
                    <p>Your handmade favorites will appear here after you place an order.</p>
                    <a class="pink-button" href="products.php">Explore Products</a>
                </div>
            <?php else: ?>
                <div class="profile-orders-list">
                    <?php foreach ($orders as $o): ?>
                        <article class="profile-order-row">
                            <div class="profile-order-icon">♡</div>

                            <div class="profile-order-info">
                                <strong>#ORD-<?= str_pad((string)$o['id'], 3, '0', STR_PAD_LEFT) ?></strong>
                                <small><?= htmlspecialchars(date('F j, Y', strtotime($o['created_at'])), ENT_QUOTES, 'UTF-8') ?></small>
                                <small>
                                    <?= htmlspecialchars($o['series'] ?? 'Beaded accessory', ENT_QUOTES, 'UTF-8') ?>
                                    · <?= (int)($o['layers'] ?? 0) ?> layers
                                </small>
                            </div>

                            <strong class="profile-order-total">
                                ₱<?= number_format((float)$o['total'], 2) ?>
                            </strong>

                            <span class="status-pill <?= bb_order_status_class($o['status']) ?>">
                                <?= htmlspecialchars(ucwords(str_replace('_', ' ', $o['status'])), ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <a class="btn-soft"
                               href="order-details.php?id=<?= (int)$o['id'] ?>">
                                View Details
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="profile-view <?= $view === 'personal' ? 'is-active' : '' ?>"
                 data-profile-panel="personal"
                 <?= $view !== 'personal' ? 'hidden' : '' ?>>

            <div class="profile-view-heading">
                <div>
                    <h2>Personal Information</h2>
                    <p>Keep your account details up to date.</p>
                </div>
                <a class="text-back" href="profile.php?view=overview"
                   data-profile-view="overview">← Profile Overview</a>
            </div>

            <?php if ($saved === 'profile'): ?>
                <p class="notice" role="status">Your personal information has been updated.</p>
            <?php elseif ($error === 'profile'): ?>
                <p class="error-note" role="alert">
                    We couldn't update your details. Check the information and try again.
                </p>
            <?php endif; ?>

            <form class="profile-form" method="post" action="update-profile.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                <label for="firstName">First Name</label>
                <input id="firstName" name="first_name" pattern="[A-Za-zÀ-ÖØ-öø-ÿÑñ][A-Za-zÀ-ÖØ-öø-ÿÑñ .'\-]*" title="Letters only (spaces, hyphens, apostrophes and periods are OK)"
                       value="<?= htmlspecialchars($u['first_name'], ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" required>

                <label for="lastName">Last Name</label>
                <input id="lastName" name="last_name" pattern="[A-Za-zÀ-ÖØ-öø-ÿÑñ][A-Za-zÀ-ÖØ-öø-ÿÑñ .'\-]*" title="Letters only (spaces, hyphens, apostrophes and periods are OK)"
                       value="<?= htmlspecialchars($u['last_name'], ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="100" required>

                <label for="profileEmail">Email Address</label>
                <input id="profileEmail" type="email" name="email"
                       value="<?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>"
                       maxlength="255" required>

                <button class="pink-button" type="submit">Save Changes ♡</button>
            </form>
        </section>

        <section class="profile-view <?= $view === 'password' ? 'is-active' : '' ?>"
                 data-profile-panel="password"
                 <?= $view !== 'password' ? 'hidden' : '' ?>>

            <div class="profile-view-heading">
                <div>
                    <h2>Change Password</h2>
                    <p>Choose a password with at least 8 characters, including a letter and a number.</p>
                </div>
                <a class="text-back" href="profile.php?view=overview"
                   data-profile-view="overview">← Profile Overview</a>
            </div>

            <?php if ($saved === 'password'): ?>
                <p class="notice" role="status">Your password has been changed successfully.</p>
            <?php elseif ($error === 'password'): ?>
                <p class="error-note" role="alert">
                    Password update failed. Check your current password and confirmation.
                </p>
            <?php endif; ?>

            <form class="profile-form" method="post" action="update-password.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                <label for="currentPassword">Current Password</label>
                <input id="currentPassword" type="password"
                       name="current_password" autocomplete="current-password" required>

                <label for="newPassword">New Password</label>
                <input id="newPassword" type="password"
                       name="new_password" minlength="8"
                       autocomplete="new-password" required>

                <label for="confirmPassword">Confirm New Password</label>
                <input id="confirmPassword" type="password"
                       name="confirm_password" minlength="8"
                       autocomplete="new-password" required>

                <button class="pink-button" type="submit">Update Password ♡</button>
            </form>
        </section>

    </div>
</section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="profile.js" defer></script>
<script src="main.js" defer></script>

</body>
</html>

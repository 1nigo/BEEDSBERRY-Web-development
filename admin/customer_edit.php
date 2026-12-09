<?php
require __DIR__ . '/_init.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$user = db_query('SELECT * FROM users WHERE id = ?', [$id])->fetch();
if (!$user) {
    flash('That customer does not exist.', 'err');
    redirect('customers.php');
}

$errors = [];
$in = [
    'first_name' => $user['first_name'],
    'last_name'  => $user['last_name'],
    'email'      => $user['email'],
    'is_active'  => (int)$user['is_active'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $in['first_name'] = str_in($_POST, 'first_name', 200);
    $in['last_name']  = str_in($_POST, 'last_name', 200);
    $in['email']      = str_in($_POST, 'email', 300);
    $in['is_active']  = isset($_POST['is_active']) ? 1 : 0;
    $newPass          = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';

    if ($in['first_name'] === '' || mb_strlen($in['first_name']) > 100) $errors[] = 'First name is required (max 100 characters).';
    if ($in['last_name'] === ''  || mb_strlen($in['last_name']) > 100)  $errors[] = 'Last name is required (max 100 characters).';
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($in['email']) > 255) $errors[] = 'Enter a valid email (max 255 characters).';
    if ($newPass !== '' && strlen($newPass) < 6) $errors[] = 'A new password must be at least 6 characters.';

    if (!$errors) {
        $dupe = db_query('SELECT id FROM users WHERE email = ? AND id <> ?', [$in['email'], $id])->fetch();
        if ($dupe) $errors[] = 'Another customer already uses that email.';
    }

    if (!$errors) {
        db_query(
            'UPDATE users SET first_name = ?, last_name = ?, email = ?, is_active = ? WHERE id = ?',
            [$in['first_name'], $in['last_name'], $in['email'], $in['is_active'], $id]
        );
        if ($newPass !== '') {
            db_query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($newPass, PASSWORD_DEFAULT), $id]);
        }
        flash('Customer saved.');
        redirect('customers.php');
    }
}

admin_header('Edit customer', 'customers');
?>
<p><a href="customers.php">‹ Back to customers</a></p>
<?php foreach ($errors as $e): ?><div class="flash err"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="form-grid">
    <div class="field"><label for="first_name">First name</label>
      <input type="text" id="first_name" name="first_name" value="<?= h($in['first_name']) ?>" maxlength="100" required></div>
    <div class="field"><label for="last_name">Last name</label>
      <input type="text" id="last_name" name="last_name" value="<?= h($in['last_name']) ?>" maxlength="100" required></div>
    <div class="field"><label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= h($in['email']) ?>" maxlength="255" required></div>
    <div class="field"><label for="new_password">New password <span class="muted">(leave blank to keep)</span></label>
      <input type="password" id="new_password" name="new_password" autocomplete="new-password"></div>
  </div>
  <p><label><input type="checkbox" name="is_active" value="1" <?= $in['is_active'] ? 'checked' : '' ?>> Account active (can log in and order)</label></p>
  <button class="btn" type="submit">Save customer</button>
  <a class="btn alt" href="customers.php">Cancel</a>
</form>
<?php admin_footer();

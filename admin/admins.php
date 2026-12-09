<?php
/**
 * Admin accounts — replaces the old create_admin.php (which took passwords in the URL).
 */
require __DIR__ . '/_init.php';

const MIN_ADMIN_PASSWORD = 8;
$me = (int)$_SESSION['admin_id'];

/* ---------- POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = str_in($_POST, 'action', 20);
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'add') {
        $username = str_in($_POST, 'username', 100);
        $email    = str_in($_POST, 'email', 300);
        $pass     = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $errors   = [];

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) $errors[] = 'Username must be 3–100 letters, numbers, dots, dashes or underscores.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) $errors[] = 'Enter a valid email address.';
        if (strlen($pass) < MIN_ADMIN_PASSWORD) $errors[] = 'Password must be at least ' . MIN_ADMIN_PASSWORD . ' characters.';
        if (!$errors && db_query('SELECT id FROM admins WHERE email = ? OR username = ?', [$email, $username])->fetch()) {
            $errors[] = 'An admin with that username or email already exists.';
        }
        if ($errors) {
            foreach ($errors as $e) flash($e, 'err');
        } else {
            db_query('INSERT INTO admins (username, email, password_hash) VALUES (?, ?, ?)',
                     [$username, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash("Admin “{$username}” created.");
        }
    } elseif ($action === 'password') {
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (strlen($pass) < MIN_ADMIN_PASSWORD) {
            flash('Password must be at least ' . MIN_ADMIN_PASSWORD . ' characters.', 'err');
        } elseif (!db_query('SELECT id FROM admins WHERE id = ?', [$id])->fetch()) {
            flash('That admin no longer exists.', 'err');
        } else {
            db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            flash('Password updated.');
        }
    } elseif ($action === 'delete') {
        if ($id === $me) {
            flash('You cannot delete your own account while logged in.', 'err');
        } else {
            // Single statement so the "never delete the last admin" rule cannot race.
            $n = db_query(
                'DELETE FROM admins WHERE id = ? AND (SELECT c FROM (SELECT COUNT(*) AS c FROM admins) t) > 1',
                [$id]
            )->rowCount();
            $n ? flash('Admin deleted.') : flash('Could not delete that admin (at least one admin must remain).', 'err');
        }
    }
    redirect('admins.php');
}

$admins = db_query('SELECT id, username, email, created_at FROM admins ORDER BY id')->fetchAll();

admin_header('Admin accounts', 'admins');
?>
<div class="table-wrap">
  <table>
    <thead><tr><th>Username</th><th>Email</th><th>Created</th><th>New password</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($admins as $a): $isMe = (int)$a['id'] === $me; ?>
      <tr>
        <td><?= h($a['username']) ?> <?= $isMe ? '<span class="badge on">you</span>' : '' ?></td>
        <td><?= h($a['email']) ?></td>
        <td><?= h(date('M j, Y', strtotime($a['created_at']))) ?></td>
        <td>
          <form method="post" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <input type="password" name="password" placeholder="min <?= MIN_ADMIN_PASSWORD ?> chars" autocomplete="new-password" style="width:150px">
            <button class="btn sm alt" type="submit">Set</button>
          </form>
        </td>
        <td class="actions">
          <?php if (!$isMe): ?>
          <form method="post" onsubmit="return confirm('Delete admin <?= h(addslashes($a['username'])) ?>?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button class="btn sm danger" type="submit">Delete</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<form method="post" class="panel" style="margin-top:18px">
  <h2 style="margin-top:0">Add an admin</h2>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <div class="form-grid">
    <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" maxlength="100" required></div>
    <div class="field"><label for="email">Email (used to log in)</label><input type="email" id="email" name="email" maxlength="255" required></div>
    <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="new-password" required></div>
  </div>
  <p><button class="btn" type="submit">Create admin</button></p>
</form>
<?php admin_footer();

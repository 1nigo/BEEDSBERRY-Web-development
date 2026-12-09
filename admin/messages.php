<?php
require __DIR__ . '/_init.php';

const CONCERNS = ['Product Inquiry', 'Custom Order', 'Bulk Order', 'Complaint', 'Other'];

/* ---------- POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = str_in($_POST, 'action', 20);
    $id     = (int)($_POST['id'] ?? 0);
    $back   = 'messages.php' . (($qs = safe_back((string)($_POST['back'] ?? ''))) !== '' ? '?' . $qs : '');

    switch ($action) {
        case 'read':
            db_query('UPDATE messages SET is_read = ? WHERE id = ?', [(int)($_POST['to'] ?? 0) === 1 ? 1 : 0, $id]);
            break;
        case 'delete':
            db_query('DELETE FROM messages WHERE id = ?', [$id]);
            flash('Message deleted.');
            break;
        case 'read_all':
            db_query('UPDATE messages SET is_read = 1 WHERE is_read = 0');
            flash('All messages marked as read.');
            break;
        case 'clear_all':
            db_query('DELETE FROM messages');
            flash('All messages deleted.');
            $back = 'messages.php';
            break;
    }
    redirect($back);
}

/* ---------- GET: server-side search / filters / pagination ---------- */
$q       = str_in($_GET, 'q', 100);
$concern = str_in($_GET, 'concern', 30);
$read    = str_in($_GET, 'read', 10);                // '', unread, read
if (!in_array($concern, CONCERNS, true)) $concern = '';
if (!in_array($read, ['unread', 'read'], true)) $read = '';

$where = [];
$args  = [];
if ($q !== '') {
    $where[] = "(first_name LIKE ? ESCAPE '!' OR last_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'
                 OR message LIKE ? ESCAPE '!' OR CONCAT(first_name, ' ', last_name) LIKE ? ESCAPE '!')";
    array_push($args, like($q), like($q), like($q), like($q), like($q));
}
if ($concern !== '') { $where[] = 'concern = ?'; $args[] = $concern; }
if ($read !== '')    { $where[] = 'is_read = ?'; $args[] = $read === 'read' ? 1 : 0; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)db_query("SELECT COUNT(*) FROM messages $whereSql", $args)->fetchColumn();
$p     = paginate($total);
$rows  = db_query(
    "SELECT * FROM messages $whereSql ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?",
    array_merge($args, [$p['per'], $p['offset']])
)->fetchAll();

$params = array_filter(['q' => $q, 'concern' => $concern, 'read' => $read], fn($v) => $v !== '');
$back   = http_build_query(array_merge($params, $p['page'] > 1 ? ['page' => $p['page']] : []));
$allCount = (int)db_query('SELECT COUNT(*) FROM messages')->fetchColumn();

admin_header('Messages', 'messages');
?>
<form class="toolbar" method="get">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Search name, email or message…" maxlength="100" style="min-width:260px">
  <select name="concern">
    <option value="">All concerns</option>
    <?php foreach (CONCERNS as $c): ?>
      <option value="<?= h($c) ?>" <?= $c === $concern ? 'selected' : '' ?>><?= h($c) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="read">
    <option value="">Read &amp; unread</option>
    <option value="unread" <?= $read === 'unread' ? 'selected' : '' ?>>Unread only</option>
    <option value="read"   <?= $read === 'read' ? 'selected' : '' ?>>Read only</option>
  </select>
  <button class="btn" type="submit">Search</button>
  <?php if ($params): ?><a class="btn alt" href="messages.php">Reset</a><?php endif; ?>
  <span class="muted"><?= $total ?> message<?= $total === 1 ? '' : 's' ?></span>
</form>

<?php if ($allCount): ?>
<div class="toolbar">
  <form method="post" class="inline">
    <?= csrf_field() ?><input type="hidden" name="action" value="read_all"><input type="hidden" name="back" value="<?= h($back) ?>">
    <button class="btn sm alt" type="submit">Mark all as read</button>
  </form>
  <form method="post" class="inline" onsubmit="return confirm('Delete ALL <?= $allCount ?> messages? This cannot be undone.');">
    <?= csrf_field() ?><input type="hidden" name="action" value="clear_all">
    <button class="btn sm danger" type="submit">Clear all</button>
  </form>
</div>
<?php endif; ?>

<?php if (!$rows): ?>
  <div class="panel empty">🍓 No messages<?= $params ? ' match your search' : ' yet' ?>.</div>
<?php endif; ?>

<?php foreach ($rows as $m): $unread = !(int)$m['is_read']; ?>
  <div class="msg-card <?= $unread ? 'unread' : '' ?>">
    <div class="head">
      <div>
        <strong><?= h($m['first_name'] . ' ' . $m['last_name']) ?></strong>
        <a href="mailto:<?= h($m['email']) ?>"><?= h($m['email']) ?></a>
      </div>
      <div>
        <span class="badge"><?= h($m['concern']) ?></span>
        <?php if ($unread): ?><span class="badge pending">New</span><?php endif; ?>
      </div>
    </div>
    <p class="body"><?= h($m['message']) ?></p>
    <div class="foot">
      <span class="muted"><?= h(date('M j, Y g:ia', strtotime($m['created_at']))) ?></span>
      <span>
        <form method="post" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="read">
          <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <input type="hidden" name="to" value="<?= $unread ? 1 : 0 ?>">
          <input type="hidden" name="back" value="<?= h($back) ?>">
          <button class="btn sm alt" type="submit"><?= $unread ? 'Mark read' : 'Mark unread' ?></button>
        </form>
        <form method="post" class="inline" onsubmit="return confirm('Delete this message?');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <input type="hidden" name="back" value="<?= h($back) ?>">
          <button class="btn sm danger" type="submit">Delete</button>
        </form>
      </span>
    </div>
  </div>
<?php endforeach; ?>
<?= pager($p, $params) ?>
<?php admin_footer();

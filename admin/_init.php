<?php
/**
 * admin/_init.php — shared bootstrap for every page under /admin/.
 * Loads the DB + session (../config.php), enforces admin login,
 * and provides escaping, CSRF, flash messages, pagination and layout helpers.
 */
require __DIR__ . '/../config.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (empty($_SESSION['admin_id'])) {
    header('Location: ../custlogin.php');
    exit;
}

// Confirm the admin still exists (e.g. deleted from another session).
$chk = $pdo->prepare('SELECT id FROM admins WHERE id = ?');
$chk->execute([(int)$_SESSION['admin_id']]);
if (!$chk->fetch()) {
    $_SESSION = [];
    session_destroy();
    header('Location: ../custlogin.php');
    exit;
}

const ORDER_STATUSES = [
    'pending'       => 'Pending',
    'confirmed'     => 'Confirmed',
    'in_production' => 'In production',
    'ready'         => 'Ready',
    'completed'     => 'Completed',
    'cancelled'     => 'Cancelled',
];

const PER_PAGE = 10;

if (!function_exists('h')) {
function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
}

function peso($n): string
{
    return '₱' . number_format((float)$n, 2);
}

/* ---------- CSRF ---------- */
if (!function_exists('csrf_token')) {
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
}

if (!function_exists('csrf_field')) {
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}
}

/** Call at the top of every POST handler. */
function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST'
        || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        die('Invalid or expired request. Go back, refresh the page and try again.');
    }
}

/* ---------- Flash messages ---------- */
function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['admin_flash'][] = ['msg' => $msg, 'type' => $type];
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Pagination ---------- */
function paginate(int $total, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage, 'total' => $total];
}

function pager(array $p, array $params = []): string
{
    if ($p['pages'] <= 1) return '';
    $out = '<div class="pager">';
    $link = function (int $n, string $label, bool $active = false, bool $disabled = false) use ($params) {
        if ($disabled) return '<span class="disabled">' . $label . '</span>';
        $q = http_build_query(array_merge($params, ['page' => $n]));
        return '<a href="?' . h($q) . '"' . ($active ? ' class="active"' : '') . '>' . $label . '</a>';
    };
    $out .= $link($p['page'] - 1, '‹ Prev', false, $p['page'] <= 1);
    $start = max(1, $p['page'] - 2);
    $end   = min($p['pages'], $p['page'] + 2);
    for ($i = $start; $i <= $end; $i++) $out .= $link($i, (string)$i, $i === $p['page']);
    $out .= $link($p['page'] + 1, 'Next ›', false, $p['page'] >= $p['pages']);
    return $out . '</div>';
}

/**
 * Escape LIKE wildcards so user input is matched literally.
 * Always pair with:  LIKE ? ESCAPE '!'
 */
function like(string $s): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s) . '%';
}

/** Prepared-statement helper: ints bind as INT (needed for LIMIT/OFFSET), the rest as strings. */
function db_query(string $sql, array $params = []): PDOStatement
{
    global $pdo;
    $st = $pdo->prepare($sql);
    foreach (array_values($params) as $i => $v) {
        $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->execute();
    return $st;
}

/** Read a POST/GET value as a trimmed string (arrays and missing values become ''). */
function str_in(array $src, string $key, int $max = 1000): string
{
    $v = $src[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

/** Only allow a plain query string to be echoed back into a redirect. */
function safe_back(string $qs): string
{
    return preg_replace('/[^A-Za-z0-9_=&%.+\-]/', '', $qs);
}

/* ---------- Secure image upload (products) ---------- */
const UPLOAD_DIR     = __DIR__ . '/../uploads/products/';
const UPLOAD_URL     = '../uploads/products/';
const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;
const UPLOAD_TYPES   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

/**
 * Validates and stores an uploaded image. Returns the stored file name,
 * or null if no file was chosen. Throws RuntimeException with a
 * user-friendly message if the file is rejected.
 *
 * Security: the real MIME type is sniffed from the file bytes (not the
 * browser-supplied type or the extension), the file must decode as an
 * image, and it is stored under a random name with an extension WE pick.
 */
function save_uploaded_image(string $field): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f) || is_array($f['error'] ?? null)) return null;
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('That image is too large (max 2 MB).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('The image upload failed. Please try again.');
    }
    if ($f['size'] > UPLOAD_MAX_BYTES || $f['size'] < 1) {
        throw new RuntimeException('Images must be between 1 byte and 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime])) {
        throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
    }
    $info = @getimagesize($f['tmp_name']);
    if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] > 6000 || $info[1] > 6000) {
        throw new RuntimeException('That file is not a valid image (max 6000×6000 px).');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('The upload folder is not available.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . UPLOAD_TYPES[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Could not save the image. Check folder permissions on uploads/products.');
    }
    @chmod(UPLOAD_DIR . $name, 0644);
    return $name;
}

/** Delete a stored product image. Only files matching our own naming scheme are ever touched. */
function delete_product_image(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif)$/', $name)) {
        @unlink(UPLOAD_DIR . $name);
    }
}

function product_img(?string $name): string
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif)$/', $name)) {
        return '<img class="thumb" src="' . h(UPLOAD_URL . $name) . '" alt="">';
    }
    return '<span class="thumb" style="display:inline-block"></span>';
}

/* ---------- Layout ---------- */
function admin_header(string $title, string $active): void
{
    global $pdo;
    $unread = (int)$pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    $nav = [
        'dashboard' => ['index.php', 'Dashboard'],
        'orders'    => ['orders.php', 'Orders'],
        'customers' => ['customers.php', 'Customers'],
        'products'  => ['products.php', 'Products'],
        'messages'  => ['messages.php', 'Messages' . ($unread ? " ($unread)" : '')],
        'admins'    => ['admins.php', 'Admins'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry Admin | <?= h($title) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="admin.css?v=2">
</head>
<body class="admin">
  <header class="admin-bar">
    <strong class="brand">🍓 Beedsberry Admin</strong>
    <nav>
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= h($href) ?>" class="<?= $key === $active ? 'active' : '' ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <span class="who"><?= h($_SESSION['admin_username'] ?? 'admin') ?> · <form method="post" action="../logout.php" class="inline-logout"><?= csrf_field() ?><input type="hidden" name="portal" value="admin"><button type="submit" class="link-btn">Log out</button></form></span>
  </header>
  <main class="admin-wrap">
    <h1><?= h($title) ?></h1>
    <?php foreach (($_SESSION['admin_flash'] ?? []) as $f): ?>
      <div class="flash <?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
    <?php endforeach; unset($_SESSION['admin_flash']); ?>
<?php
}

function admin_footer(): void
{
    echo "  </main>\n</body>\n</html>\n";
}

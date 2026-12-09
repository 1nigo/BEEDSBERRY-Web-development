<?php
if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(403);
    exit;
}

const AUTH_CUSTOMER_SESSION_NAME = 'BEEDSBERRY_CUST_SESS';
const AUTH_ADMIN_SESSION_NAME    = 'BEEDSBERRY_ADMIN_SESS';
const AUTH_IDLE_TIMEOUT          = 1800;
const AUTH_MAX_ATTEMPTS          = 5;
const AUTH_LOCK_MINUTES          = 15;
const AUTH_ADMIN_SCRIPTS = [
    'login.php',
    'process_admin_login.php',
    'dashboard.php',
    'clear_messages.php',
    'delete_message.php',
    'admin-orders.php',
    'admin-order-details.php',
    'admin-customers.php',
    'admin-products.php',
    'admin-messages.php',
    'admin-accounts.php',
];


function auth_portal(): string
{
    static $portal = null;

    if ($portal !== null) {
        return $portal;
    }

    if (defined('BEEDSBERRY_PORTAL') && in_array(BEEDSBERRY_PORTAL, ['admin', 'customer'], true)) {
        $portal = BEEDSBERRY_PORTAL;
        return $portal;
    }

    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $script     = basename($scriptPath);

    if ($script === 'logout.php') {
        $portal = (($_POST['portal'] ?? $_GET['portal'] ?? '') === 'admin') ? 'admin' : 'customer';
    } elseif (strpos($scriptPath, '/admin/') !== false) {
        $portal = 'admin';
    } else {
        $portal = in_array($script, AUTH_ADMIN_SCRIPTS, true) ? 'admin' : 'customer';
    }

    return $portal;
}

function auth_login_page(): string
{
    return 'custlogin.php';
}

function auth_identity_key(): string
{
    return auth_portal() === 'admin' ? 'admin_id' : 'user_id';
}

function auth_cookie_params(): array
{
    return [
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => auth_portal() === 'admin' ? 'Strict' : 'Lax',
    ];
}

function auth_start_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) (AUTH_IDLE_TIMEOUT * 2));

    session_name(auth_portal() === 'admin' ? AUTH_ADMIN_SESSION_NAME : AUTH_CUSTOMER_SESSION_NAME);
    session_set_cookie_params(auth_cookie_params());
    session_start();
}

function auth_destroy_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $params = session_get_cookie_params();
    $name   = session_name();

    $_SESSION = [];

    setcookie($name, '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);

    session_destroy();
}

function auth_enforce_idle_timeout(): void
{
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'logout.php') {
        return;
    }

    if (empty($_SESSION[auth_identity_key()])) {
        return;
    }

    $now  = time();
    $last = (int) ($_SESSION['last_activity'] ?? $now);

    if ($now - $last > AUTH_IDLE_TIMEOUT) {
        $loginPage = auth_login_page();
        auth_destroy_session();
        header('Location: ' . $loginPage . '?error=expired');
        exit;
    }

    $_SESSION['last_activity'] = $now;
}

function require_customer(): void
{
    if (auth_portal() !== 'customer' || empty($_SESSION['user_id'])) {
        header('Location: custlogin.php?redirect=order');
        exit;
    }
}

function require_admin(): void
{
    if (auth_portal() !== 'admin' || empty($_SESSION['admin_id'])) {
        header('Location: ' . (strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false ? '../custlogin.php' : 'custlogin.php'));
        exit;
    }
}

function require_customer_login(): void
{
    require_customer();
}

function require_admin_login(): void
{
    require_admin();
}

function auth_login_customer(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user_id']       = (int) $user['id'];
    $_SESSION['first_name']    = $user['first_name'];
    $_SESSION['last_activity'] = time();
}

function auth_login_admin(array $admin): void
{
    if (session_name() !== AUTH_ADMIN_SESSION_NAME) {
        auth_destroy_session();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) (AUTH_IDLE_TIMEOUT * 2));
        session_name(AUTH_ADMIN_SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    session_regenerate_id(true);

    $_SESSION['admin_id']       = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['last_activity']  = time();
}

function auth_flash_set(string $message): void
{
    $_SESSION['auth_flash'] = $message;
}

function auth_flash_pull(): ?string
{
    $message = $_SESSION['auth_flash'] ?? null;
    unset($_SESSION['auth_flash']);

    return is_string($message) ? $message : null;
}

function auth_format_wait(int $seconds): string
{
    $minutes = intdiv($seconds, 60);
    $secs    = $seconds % 60;
    $parts   = [];

    if ($minutes > 0) {
        $parts[] = $minutes . ' minute' . ($minutes === 1 ? '' : 's');
    }

    if ($secs > 0 || $parts === []) {
        $parts[] = $secs . ' second' . ($secs === 1 ? '' : 's');
    }

    return implode(' ', $parts);
}

function auth_lockout_message(int $seconds): string
{
    return 'Too many failed login attempts. Please try again in ' . auth_format_wait($seconds) . '.';
}

function auth_lock_seconds_remaining(PDO $pdo, string $portal, string $identifier): int
{
    $stmt = $pdo->prepare(
        'SELECT GREATEST(TIMESTAMPDIFF(SECOND, NOW(), locked_until), 0) AS remaining
         FROM login_attempts
         WHERE portal = ? AND identifier = ? AND locked_until IS NOT NULL'
    );
    $stmt->execute([$portal, $identifier]);
    $row = $stmt->fetch();

    return $row ? (int) $row['remaining'] : 0;
}

function auth_record_failed_login(PDO $pdo, string $portal, string $identifier): int
{
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    $stmt = $pdo->prepare(
        'INSERT INTO login_attempts (portal, identifier, ip_address, failed_count, last_failed_at)
         VALUES (?, ?, ?, 1, NOW())
         ON DUPLICATE KEY UPDATE
            failed_count   = IF(locked_until IS NOT NULL AND locked_until <= NOW(), 1, failed_count + 1),
            locked_until   = IF(locked_until IS NOT NULL AND locked_until <= NOW(), NULL, locked_until),
            ip_address     = ?,
            last_failed_at = NOW()'
    );
    $stmt->execute([$portal, $identifier, $ip, $ip]);

    $lock = $pdo->prepare(
        'UPDATE login_attempts
         SET locked_until = DATE_ADD(NOW(), INTERVAL ' . AUTH_LOCK_MINUTES . ' MINUTE)
         WHERE portal = ? AND identifier = ? AND failed_count >= ? AND locked_until IS NULL'
    );
    $lock->execute([$portal, $identifier, AUTH_MAX_ATTEMPTS]);

    return auth_lock_seconds_remaining($pdo, $portal, $identifier);
}

function auth_clear_failed_logins(PDO $pdo, string $portal, string $identifier): void
{
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE portal = ? AND identifier = ?');
    $stmt->execute([$portal, $identifier]);
}

function validate_password_strength(string $password): array
{
    $errors = [];

    if (mb_strlen($password, 'UTF-8') < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }

    if (!preg_match('/[A-Za-z]/', $password)) {
        $errors[] = 'Password must contain at least one letter.';
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }

    return $errors;
}

auth_start_session();
auth_enforce_idle_timeout();

<?php
/**
 * includes/helpers.php
 * Small shared helpers for the whole site. Owner: Lead Developer.
 *
 * Loaded once by config.php, so any page that does
 *   require __DIR__ . '/config.php';
 * can use these functions.
 *
 * Names are chosen so they do not clash with functions members already wrote
 * (admin/_init.php has h(), redirect(), flash(), peso(), csrf_field();
 *  includes/auth.php has auth_flash_set(), require_customer(), etc.).
 * Please don't add a function here with one of those names.
 */

if (!function_exists('e')) {
    /** Escape text before printing it in HTML. Use: <?= e($name) ?> */
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect_to')) {
    /** Send the browser to another page and stop. Use: redirect_to('my_orders.php'); */
    function redirect_to(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('set_flash')) {
    /**
     * Save a one-time message to show on the next page.
     * $type: 'success', 'error' or 'info' (anything else becomes 'info').
     * Use: set_flash('success', 'Order placed!'); redirect_to('my_orders.php');
     */
    function set_flash(string $type, string $message): void
    {
        if (!in_array($type, ['success', 'error', 'info'], true)) {
            $type = 'info';
        }
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('render_flash')) {
    /**
     * Print saved messages once, then forget them.
     * Put <?php render_flash(); ?> near the top of the page body.
     * Styled by Frontend with .flash, .flash-success, .flash-error, .flash-info
     */
    function render_flash(): void
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        foreach ($messages as $flash) {
            echo '<div class="flash flash-' . e($flash['type']) . '" role="alert">'
                . e($flash['message'])
                . '</div>';
        }
    }
}

if (!function_exists('format_peso')) {
    /** Show money the same way everywhere. Use: <?= format_peso(175) ?>  → ₱175.00 */
    function format_peso($amount): string
    {
        return '₱' . number_format((float) $amount, 2);
    }
}//add

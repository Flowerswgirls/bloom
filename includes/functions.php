<?php
/**
 * Shared helpers for Bloom. Owner: Asel (M1).
 *
 * Every page loads this through includes/auth.php:
 *     require_once __DIR__ . '/../includes/auth.php';
 * It starts the session, sets safe defaults and registers error handling.
 * Targets PHP 7.4 or newer.
 */

require_once __DIR__ . '/error.php';

/* ------------------------------------------------------------------
 * Configuration
 * ---------------------------------------------------------------- */

/** Settings from includes/config.php (empty array if the file is missing). */
function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        $loaded = is_file($file) ? require $file : [];
        $config = is_array($loaded) ? $loaded : [];
    }
    return $config;
}

bloom_register_error_handling();

/* ------------------------------------------------------------------
 * Session and basic security headers
 * ---------------------------------------------------------------- */

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ------------------------------------------------------------------
 * Output and URLs
 * ---------------------------------------------------------------- */

/** Escape text for HTML. Use on EVERY echo of dynamic data:  <?= e($name) ?> */
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build a link inside the project: url('pages/catalog.php?sort=price_asc').
 * Works whatever folder the project lives in (see base_url in config.php).
 * Escape it when you print it:  href="<?= e(url('index.php')) ?>"
 */
function url(string $path = ''): string
{
    $base = rtrim((string) (app_config()['base_url'] ?? '/bloom'), '/');
    return $base . '/' . ltrim($path, '/');
}

/** Redirect to a path inside the project and stop. External addresses are never used. */
function redirect(string $path): void
{
    $target = str_replace(["\r", "\n"], '', url($path));
    header('Location: ' . $target);
    exit;
}

/** Path of the current request relative to the project (used for ?next=). */
function current_path(): string
{
    $uri  = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $base = rtrim((string) (app_config()['base_url'] ?? '/bloom'), '/');
    if ($base !== '' && strpos($uri, $base . '/') === 0) {
        $uri = substr($uri, strlen($base) + 1);
    }
    return ltrim($uri, '/');
}

/**
 * Accept a ?next= value only if it is a plain project page such as
 * "pages/orders.php?id=3". Anything else (other sites, "//evil.com",
 * "javascript:") returns '' so the caller falls back to the home page.
 */
function safe_next($next): string
{
    if (!is_string($next) || $next === '' || strlen($next) > 200) {
        return '';
    }
    if (strpos($next, '..') !== false) {
        return '';
    }
    $pattern = '#^[A-Za-z0-9_\-]+(/[A-Za-z0-9_\-]+)*\.php(\?[A-Za-z0-9_=&%.\-]*)?$#';
    return preg_match($pattern, $next) === 1 ? $next : '';
}

/* ------------------------------------------------------------------
 * Request input
 * ---------------------------------------------------------------- */

/** Trimmed text from $_POST[$key]; '' if missing or not plain text (e.g. an array). */
function post_str(string $key): string
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : '';
}

/** Trimmed text from $_GET[$key]; '' if missing or not plain text. */
function get_str(string $key): string
{
    return (isset($_GET[$key]) && is_string($_GET[$key])) ? trim($_GET[$key]) : '';
}

/* ------------------------------------------------------------------
 * CSRF protection
 * ---------------------------------------------------------------- */

/** The token for this session (created on first use). */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/** Hidden input to put inside EVERY POST form:  <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** True if the posted csrf_token matches the session token. */
function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/**
 * Call at the top of every POST handler. On a missing or wrong token the
 * request stops with the 403 page.
 *     if ($_SERVER['REQUEST_METHOD'] === 'POST') { verify_csrf(); ... }
 */
function verify_csrf(): void
{
    if (!csrf_valid()) {
        show_403('Your form has expired or is not valid. Please go back, reload the page and try again.');
    }
}

/* ------------------------------------------------------------------
 * Flash messages (shown once, on the next page)
 * ---------------------------------------------------------------- */

/** Queue a message. $type: success, error, info or warning. */
function set_flash(string $type, string $msg): void
{
    $allowed = ['success', 'error', 'info', 'warning'];
    if (!in_array($type, $allowed, true)) {
        $type = 'info';
    }
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

/**
 * Print and clear queued messages. header.php calls this once.
 * Markup: <div class="flash-area"><div class="flash flash-success">text</div></div>
 */
function show_flash(): void
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return;
    }
    echo '<div class="flash-area">';
    foreach ($_SESSION['flash'] as $flash) {
        $type = e($flash['type'] ?? 'info');
        $role = ($flash['type'] ?? '') === 'error' ? 'alert' : 'status';
        echo '<div class="flash flash-' . $type . '" role="' . $role . '">' . e($flash['msg'] ?? '') . '</div>';
    }
    echo '</div>';
    unset($_SESSION['flash']);
}

/* ------------------------------------------------------------------
 * Validation. All return true/false except validate_int().
 * ---------------------------------------------------------------- */

/** Not empty after trimming. */
function validate_required($value): bool
{
    if (is_array($value) || $value === null) {
        return false;
    }
    return trim((string) $value) !== '';
}

/** Looks like an email address and is at most 254 characters. */
function validate_email($value): bool
{
    if (!is_string($value)) {
        return false;
    }
    $value = trim($value);
    return $value !== '' && strlen($value) <= 254 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

/** Length in characters (after trimming) is between $min and $max. */
function validate_length($value, int $min, int $max): bool
{
    if (!is_string($value)) {
        return false;
    }
    $length = mb_strlen(trim($value), 'UTF-8');
    return $length >= $min && $length <= $max;
}

/**
 * Whole number check. Returns the INTEGER if valid, or null if not.
 * Compare with === null (0 is a valid result when $min is 0):
 *     $id = validate_int($_GET['id'] ?? null, 1);
 *     if ($id === null) { show_404(); }
 */
function validate_int($value, ?int $min = null, ?int $max = null): ?int
{
    if (is_string($value)) {
        $value = trim($value);
    }
    if (is_int($value)) {
        $number = $value;
    } elseif (is_string($value) && preg_match('/^-?\d{1,18}$/', $value) === 1) {
        $number = (int) $value;
    } else {
        return null;
    }
    if ($min !== null && $number < $min) {
        return null;
    }
    if ($max !== null && $number > $max) {
        return null;
    }
    return $number;
}

<?php
/**
 * Authentication and roles. Owner: Asel (M1).
 *
 * Put this at the top of EVERY page (it loads functions.php and db.php too):
 *     require_once __DIR__ . '/../includes/auth.php';      // pages/*.php
 *     require_once __DIR__ . '/includes/auth.php';         // index.php in the root
 *
 * Session keys set at login (see docs/CONTRACTS.md):
 *     $_SESSION['user_id'] (int), $_SESSION['name'], $_SESSION['role'] ('customer' | 'admin')
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

/** Is somebody logged in? */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** ['id' => int, 'name' => string, 'role' => string] or null for guests. */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'   => (int) $_SESSION['user_id'],
        'name' => (string) ($_SESSION['name'] ?? ''),
        'role' => (string) ($_SESSION['role'] ?? 'customer'),
    ];
}

/** Is the logged-in user an admin? (session value, for showing menu items) */
function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

/** Store the user in the session. Called by login.php after password_verify(). */
function login_user(array $user): void
{
    session_regenerate_id(true);          // new session id: prevents session fixation
    unset($_SESSION['_csrf']);            // fresh CSRF token for the new session
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['name']    = (string) $user['name'];
    $_SESSION['role']    = (string) $user['role'];
}

/** Forget the user completely (and the cart, which lives in the session). */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();                      // brand new empty session (needed for the flash message)
    session_regenerate_id(true);
}

/** Pages for logged-in users. Guests are sent to the login page and come back afterwards. */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('info', 'Please log in to continue.');
        redirect('pages/login.php?next=' . rawurlencode(current_path()));
    }
}

/**
 * Admin pages. Guests go to login, customers get the 403 page.
 * The role is re-checked in the database, so a changed role takes effect at once.
 */
function require_admin(): void
{
    require_login();
    $stmt = db()->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    if ($role !== 'admin') {
        show_403('This area is only for shop administrators.');
    }
}

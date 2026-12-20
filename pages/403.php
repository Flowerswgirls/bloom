<?php
/**
 * "Access denied". Owner: Asel (M1).
 * Shown by show_403() when someone is not allowed to see a page or record.
 * show_403('text') passes its message in $message.
 */
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    http_response_code(403);
}

$message = (isset($message) && is_string($message) && $message !== '')
    ? $message
    : 'You do not have permission to open this page.';

$page_title = 'Access denied — Fialka';
$extra_css = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="error-page">
    <p class="error-code" aria-hidden="true">403</p>
    <h1>Access denied</h1>
    <p><?= e($message) ?></p>
    <div class="auth-actions">
        <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Back to the home page</a>
        <?php if (!function_exists('is_logged_in') || !is_logged_in()): ?>
            <a class="btn btn-secondary" href="<?= e(url('pages/login.php')) ?>">Log in</a>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

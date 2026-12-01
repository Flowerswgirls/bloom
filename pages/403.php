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

$page_title = 'Access denied';
require __DIR__ . '/../includes/header.php';
?>
<section class="container error-page">
    <h1>Access denied</h1>
    <p><?= e($message) ?></p>
    <p>
        <a class="btn" href="<?= e(url('index.php')) ?>">Back to the home page</a>
        <?php if (!function_exists('is_logged_in') || !is_logged_in()): ?>
            <a href="<?= e(url('pages/login.php')) ?>">Log in</a>
        <?php endif; ?>
    </p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

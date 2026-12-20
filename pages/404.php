<?php
/**
 * "Page not found". Owner: Asel (M1).
 * Shown by show_404() and by Apache for unknown addresses (if configured).
 */
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    http_response_code(404);
}

$page_title = 'Page not found — Fialka';
$extra_css = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="error-page">
    <p class="error-code" aria-hidden="true">404</p>
    <h1>Page not found</h1>
    <p>Sorry, we could not find what you were looking for. It may have been moved or it never existed.</p>
    <div class="auth-actions">
        <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Back to the home page</a>
        <a class="btn btn-secondary" href="<?= e(url('pages/catalog.php')) ?>">Browse bouquets</a>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

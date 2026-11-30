<?php
/**
 * "Page not found". Owner: Asel (M1).
 * Shown by show_404() and by Apache for unknown addresses (if configured).
 */
require_once __DIR__ . '/../includes/functions.php';

if (!headers_sent()) {
    http_response_code(404);
}

$page_title = 'Page not found';
require __DIR__ . '/../includes/header.php';
?>
<section class="container error-page">
    <h1>Page not found</h1>
    <p>Sorry, we could not find what you were looking for. It may have been moved or it never existed.</p>
    <p>
        <a class="btn" href="<?= e(url('index.php')) ?>">Back to the home page</a>
        <a href="<?= e(url('pages/catalog.php')) ?>">Browse bouquets</a>
    </p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

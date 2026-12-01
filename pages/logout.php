<?php
/**
 * Log out. Owner: Asel (M1).
 * Logging out changes state, so it is a POST with a CSRF token.
 * A plain link to this page (GET) only shows a "Log out" confirmation button.
 *
 * Header menu tip: use a small form instead of a link:
 *   <form method="post" action="<?= e(url('pages/logout.php')) ?>">
 *       <?= csrf_field() ?><button type="submit">Log out</button>
 *   </form>
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    logout_user();
    set_flash('success', 'You have been logged out.');
    redirect('index.php');
}

if (!is_logged_in()) {
    redirect('index.php');
}

$page_title = 'Log out';
require __DIR__ . '/../includes/header.php';
?>
<section class="container auth-page">
    <h1>Log out</h1>
    <p>Do you want to log out of your Bloom account?</p>
    <form method="post" action="<?= e(url('pages/logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn">Log out</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

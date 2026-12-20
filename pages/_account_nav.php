<?php
/**
 * "My account" layout, part 1: opens the account area and shows its side
 * menu (Profile | My orders | Saved bouquets).
 * Owner: Aruuke (M4).
 *
 * Included by account.php, orders.php and saved_bouquets.php right after
 * the shared header, with _account_nav_end.php right before the footer.
 */

// Opened directly (not included by an account page): show nothing.
if (!function_exists('require_login')) {
    http_response_code(404);
    exit;
}
require_login();

$accountNavUser = current_user();
$accountNavCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');
$accountNavLinks = [
    ['Profile', 'pages/account.php', 'account.php'],
];

// Orders and saved bouquets are for shoppers. An admin manages all orders
// in the admin panel instead, so the admin only gets Profile here.
if (!is_admin()) {
    $accountNavLinks[] = ['My orders',      'pages/orders.php',         'orders.php'];
    $accountNavLinks[] = ['Saved bouquets', 'pages/saved_bouquets.php', 'saved_bouquets.php'];
}
?>
<div class="account-layout">

    <aside class="account-sidebar">
        <p class="account-sidebar-title">
            My account
            <span><?= e($accountNavUser['name'] ?? '') ?></span>
        </p>

        <nav aria-label="My account menu">
            <ul>
                <?php foreach ($accountNavLinks as [$label, $path, $file]): ?>
                    <?php $isActive = ($accountNavCurrent === $file); ?>
                    <li>
                        <a href="<?= e(url($path)) ?>"
                           class="<?= $isActive ? 'is-active' : '' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>

                <?php if (is_admin()): ?>
                    <li class="account-sidebar-admin">
                        <a href="<?= e(url('admin/index.php')) ?>">Admin panel →</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </aside>

    <div class="account-main">

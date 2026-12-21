<?php
/**
 * Admin layout, part 1: opens the admin area and shows the sidebar
 * (Dashboard | Products | Stems | Orders | Messages).
 * Owner: Aruuke (M4).
 *
 * Every admin page includes this right after the shared header, and
 * _nav_end.php right before the shared footer. The page content goes
 * between the two, in the column next to the sidebar.
 */

// Opened directly (not included by an admin page): show nothing.
if (!function_exists('require_admin')) {
    http_response_code(404);
    exit;
}
require_admin();

// Counts for the badges.
$adminNavPending = (int) db()->query(
    "SELECT COUNT(*) FROM orders WHERE status = 'pending'"
)->fetchColumn();

$adminNavUnread = (int) db()->query(
    'SELECT COUNT(*) FROM messages WHERE is_read = 0'
)->fetchColumn();

// Which link is active (the product form belongs to Products).
$adminNavCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');
$adminNavLinks = [
    ['Dashboard', 'admin/index.php',    ['index.php'],                     0,                ''],
    ['Products',  'admin/products.php', ['products.php', 'product_form.php'], 0,             ''],
    ['Stems',     'admin/stems.php',    ['stems.php'],                     0,                ''],
    ['Orders',    'admin/orders.php',   ['orders.php'],                    $adminNavPending, 'New (pending) orders'],
    ['Messages',  'admin/messages.php', ['messages.php'],                  $adminNavUnread,  'Unread messages'],
];
?>
<div class="admin-layout">

    <aside class="admin-sidebar">
        <p class="admin-sidebar-title">Admin panel</p>

        <nav aria-label="Admin menu">
            <ul>
                <?php foreach ($adminNavLinks as [$label, $path, $files, $badge, $badgeTitle]): ?>
                    <?php $isActive = in_array($adminNavCurrent, $files, true); ?>
                    <li>
                        <a href="<?= e(url($path)) ?>"
                           class="<?= $isActive ? 'is-active' : '' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <span><?= e($label) ?></span>
                            <?php if ($badge > 0): ?>
                                <span class="admin-badge" title="<?= e($badgeTitle) ?>">
                                    <?= (int) $badge ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <!-- The admin's own account (name, email, password). -->
        <a class="admin-sidebar-shop" href="<?= e(url('pages/account.php')) ?>">My profile</a>
        <a class="admin-sidebar-shop admin-sidebar-shop-next" href="<?= e(url('index.php')) ?>">← Back to the shop</a>
    </aside>

    <div class="admin-main">

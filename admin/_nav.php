<?php
/**
 * Admin menu: Products | Orders | Messages
 * Owner: Aruuke (M4).
 *
 * Included by every admin page right after the shared header, so the admin
 * can always reach every admin page and sees new orders and unread messages.
 * The page itself has already called require_admin().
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

// Which tab is active (the product form belongs to Products).
$adminNavCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');
$adminNavTabs = [
    'products' => ['Products', 'admin/products.php', ['products.php', 'product_form.php'], 0],
    'orders'   => ['Orders', 'admin/orders.php', ['orders.php'], $adminNavPending],
    'messages' => ['Messages', 'admin/messages.php', ['messages.php'], $adminNavUnread],
];
?>
<nav class="admin-nav" aria-label="Admin menu">
    <span class="admin-nav-title">Admin</span>

    <ul>
        <?php foreach ($adminNavTabs as [$label, $path, $files, $badge]): ?>
            <?php $isActive = in_array($adminNavCurrent, $files, true); ?>
            <li>
                <a href="<?= e(url($path)) ?>"
                   class="<?= $isActive ? 'is-active' : '' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                    <?php if ($badge > 0): ?>
                        <span class="admin-badge"
                              title="<?= $label === 'Orders' ? 'New (pending) orders' : 'Unread messages' ?>">
                            <?= (int) $badge ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<?php if ($adminNavPending > 0 && $adminNavCurrent !== 'orders.php'): ?>
    <p class="admin-alert">
        You have <strong><?= $adminNavPending ?></strong>
        new <?= $adminNavPending === 1 ? 'order' : 'orders' ?> waiting.
        <a href="<?= e(url('admin/orders.php?status=pending')) ?>">View pending orders →</a>
    </p>
<?php endif; ?>

<?php
/**
 * Admin Dashboard
 * Owner: Aruuke (M4).
 *
 * The first admin screen: what needs attention (new orders, unread
 * messages, stock) and the latest orders. Read-only: every change is
 * made on the Orders, Products and Messages pages.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

require_admin();

$pdo = db();

// --------------------------------------------------
// Numbers for the overview cards
// --------------------------------------------------

$pendingOrders = (int) $pdo->query(
    "SELECT COUNT(*) FROM orders WHERE status = 'pending'"
)->fetchColumn();

$unreadMessages = (int) $pdo->query(
    'SELECT COUNT(*) FROM messages WHERE is_read = 0'
)->fetchColumn();

$stock = $pdo->query(
    'SELECT
        COALESCE(SUM(stock = 0), 0)              AS out_of_stock,
        COALESCE(SUM(stock BETWEEN 1 AND 5), 0)  AS low_stock
     FROM products'
)->fetch(PDO::FETCH_ASSOC);

$outOfStock = (int) $stock['out_of_stock'];
$lowStock   = (int) $stock['low_stock'];

// Money from orders that were not cancelled.
$revenue = (float) $pdo->query(
    "SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled'"
)->fetchColumn();

// Today: orders placed today (and their total, without cancelled ones),
// and bouquets that must be delivered today.
$today = $pdo->query(
    "SELECT
        COUNT(*) AS orders_today,
        COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total ELSE 0 END), 0) AS sales_today
     FROM orders
     WHERE DATE(created_at) = CURDATE()"
)->fetch(PDO::FETCH_ASSOC);

$deliveriesToday = (int) $pdo->query(
    "SELECT COUNT(*) FROM orders
     WHERE delivery_date = CURDATE() AND status IN ('pending', 'confirmed')"
)->fetchColumn();

// --------------------------------------------------
// Latest orders and products that need restocking
// --------------------------------------------------

$latestOrders = $pdo->query(
    'SELECT id, customer_name, total, status, created_at, delivery_date
     FROM orders
     ORDER BY created_at DESC, id DESC
     LIMIT 5'
)->fetchAll(PDO::FETCH_ASSOC);

$restock = $pdo->query(
    'SELECT id, name, stock
     FROM products
     WHERE stock <= 5
     ORDER BY stock ASC, name ASC
     LIMIT 5'
)->fetchAll(PDO::FETCH_ASSOC);

// Stems for the builder: 20 or fewer counts as low (same as on the Stems page).
$restockStems = $pdo->query(
    'SELECT id, name, stock
     FROM flowers
     WHERE stock <= 20
     ORDER BY stock ASC, name ASC
     LIMIT 5'
)->fetchAll(PDO::FETCH_ASSOC);

// One list for the table: product or stem, with the page where it is changed.
$stockToCheck = [];
foreach ($restock as $product) {
    $stockToCheck[] = $product + ['kind' => 'Bouquet', 'link' => 'admin/product_form.php?id=' . (int) $product['id']];
}
foreach ($restockStems as $stem) {
    $stockToCheck[] = $stem + [
        'kind' => 'Stem',
        'link' => 'admin/stems.php?stock=' . ((int) $stem['stock'] === 0 ? 'out' : 'low'),
    ];
}

$page_title = 'Admin: Dashboard';
$extra_css = 'admin.css';

require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<h1>Dashboard</h1>
<p>What needs your attention today.</p>

<!-- Today at a glance -->
<p class="admin-today">
    <strong>Today, <?= e(date('j M')) ?>:</strong>
    <span><?= (int) $today['orders_today'] ?> new <?= (int) $today['orders_today'] === 1 ? 'order' : 'orders' ?></span>
    <span><?= e(format_price((float) $today['sales_today'])) ?> in sales</span>
    <span>
        <?php if ($deliveriesToday > 0): ?>
            <a href="<?= e(url('admin/orders.php')) ?>"><?= $deliveriesToday ?> to deliver today</a>
        <?php else: ?>
            nothing to deliver today
        <?php endif; ?>
    </span>
</p>

<!-- Overview cards: each one opens the page where it can be handled. -->
<div class="admin-stats">

    <a class="admin-stat <?= $pendingOrders > 0 ? 'is-attention' : '' ?>"
       href="<?= e(url('admin/orders.php?status=pending')) ?>">
        <span class="admin-stat-value"><?= $pendingOrders ?></span>
        <span class="admin-stat-label">
            New <?= $pendingOrders === 1 ? 'order' : 'orders' ?> waiting
        </span>
    </a>

    <a class="admin-stat <?= $unreadMessages > 0 ? 'is-attention' : '' ?>"
       href="<?= e(url('admin/messages.php')) ?>">
        <span class="admin-stat-value"><?= $unreadMessages ?></span>
        <span class="admin-stat-label">
            Unread <?= $unreadMessages === 1 ? 'message' : 'messages' ?>
        </span>
    </a>

    <a class="admin-stat"
       href="<?= e(url('admin/products.php?stock=out_of_stock')) ?>">
        <span class="admin-stat-value"><?= $outOfStock ?></span>
        <span class="admin-stat-label">Out of stock</span>
    </a>

    <a class="admin-stat <?= $lowStock > 0 ? 'is-attention' : '' ?>"
       href="<?= e(url('admin/products.php?stock=low_stock')) ?>">
        <span class="admin-stat-value"><?= $lowStock ?></span>
        <span class="admin-stat-label">Low stock</span>
    </a>

    <div class="admin-stat">
        <span class="admin-stat-value"><?= e(format_price($revenue)) ?></span>
        <span class="admin-stat-label">Total sales (not cancelled)</span>
    </div>

</div>

<!-- Latest orders -->
<div class="admin-section-head">
    <h2>Latest orders</h2>
    <a href="<?= e(url('admin/orders.php')) ?>">All orders →</a>
</div>

<?php if (empty($latestOrders)): ?>

    <p>No orders have been placed yet.</p>

<?php else: ?>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Order</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Placed</th>
                    <th scope="col">Delivery</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($latestOrders as $order): ?>
                    <tr>
                        <td>#<?= (int) $order['id'] ?></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></td>
                        <td><?= e($order['delivery_date'] ?? '—') ?></td>
                        <td><?= e(format_price($order['total'])) ?></td>
                        <td>
                            <span class="admin-status <?= $order['status'] === 'pending' ? 'is-pending' : '' ?>">
                                <?= e(ucfirst($order['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<!-- Bouquets and stems that need restocking -->
<div class="admin-section-head">
    <h2>Stock to check</h2>
    <a href="<?= e(url('admin/stems.php')) ?>">All stems →</a>
</div>

<?php if (empty($stockToCheck)): ?>

    <p>Nothing is running low.</p>

<?php else: ?>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Type</th>
                    <th scope="col">In stock</th>
                    <th scope="col"><span class="visually-hidden">Action</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stockToCheck as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= e($item['kind']) ?></td>
                        <td>
                            <?php if ((int) $item['stock'] === 0): ?>
                                <span class="admin-status is-pending">Out of stock</span>
                            <?php else: ?>
                                <?= (int) $item['stock'] ?> left
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= e(url($item['link'])) ?>">Restock</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php
require __DIR__ . '/_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';

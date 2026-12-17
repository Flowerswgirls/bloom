<?php
/**
 * Admin Order Management
 * Owner: Member 4
 *
 * Allows admins to view customer orders, filter them by status
 * (GET ?status=...) and update order statuses (POST with CSRF).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

require_admin();

$pdo = db();

// Available order statuses from the database ENUM.
$allowed_statuses = [
    'pending',
    'confirmed',
    'delivered',
    'cancelled'
];

/** Address of this page, keeping a valid status filter. */
function admin_orders_path(string $filter): string
{
    return 'admin/orders.php' . ($filter !== '' ? '?status=' . urlencode($filter) : '');
}

// Handle order status updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $order_id = validate_int(post_str('order_id'), 1);
    $new_status = post_str('status');

    // Return to the same filter the admin was looking at.
    $return_filter = post_str('filter');
    if (!in_array($return_filter, $allowed_statuses, true)) {
        $return_filter = '';
    }

    // Allowed values are checked on the server, not only in the <select>.
    if ($order_id === null || !in_array($new_status, $allowed_statuses, true)) {
        set_flash('error', 'Invalid order or status.');
        redirect(admin_orders_path($return_filter));
    }

    $stmt = $pdo->prepare(
        'UPDATE orders SET status = :status WHERE id = :id'
    );

    $stmt->execute([
        'status' => $new_status,
        'id' => $order_id
    ]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Order #' . $order_id . ' is now ' . ucfirst($new_status) . '.');
    } else {
        // The order may already have this status.
        set_flash('info', 'No changes were made to this order.');
    }

    redirect(admin_orders_path($return_filter));
}

// Status filter from the URL. Anything unknown means "all orders".
$filter = get_str('status');
if (!in_array($filter, $allowed_statuses, true)) {
    $filter = '';
}

// Count orders per status for the overview (always over all orders).
$counts = array_fill_keys($allowed_statuses, 0);
$stmt = $pdo->query('SELECT status, COUNT(*) AS n FROM orders GROUP BY status');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int) $row['n'];
    }
}
$total_orders = array_sum($counts);

// Get the orders to show, newest first.
if ($filter !== '') {
    $stmt = $pdo->prepare(
        'SELECT *
         FROM orders
         WHERE status = ?
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query(
        'SELECT *
         FROM orders
         ORDER BY created_at DESC, id DESC'
    );
}

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get the items of the orders shown, grouped by order ID.
$items_by_order = [];

if (!empty($orders)) {
    $ids = array_map('intval', array_column($orders, 'id'));
    $marks = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare(
        "SELECT *
         FROM order_items
         WHERE order_id IN ($marks)
         ORDER BY order_id, id"
    );
    $stmt->execute($ids);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $items_by_order[$item['order_id']][] = $item;
    }
}

$page_title = 'Manage Orders — Fialka Admin';

$extra_css = 'admin.css';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<h1>Manage Orders</h1>
<p>View customer orders and manage their statuses.</p>

<!-- Status cards: same style as the dashboard. Each card is a filter (GET ?status=...). -->
<nav class="admin-stats admin-stats-filter" aria-label="Filter orders by status">

    <a class="admin-stat <?= $filter === '' ? 'is-selected' : '' ?>"
       href="<?= e(url('admin/orders.php')) ?>"
       <?= $filter === '' ? 'aria-current="page"' : '' ?>>
        <span class="admin-stat-value"><?= (int) $total_orders ?></span>
        <span class="admin-stat-label">All orders</span>
    </a>

    <?php foreach ($allowed_statuses as $status): ?>
        <a class="admin-stat
                  <?= $filter === $status ? 'is-selected' : '' ?>
                  <?= $status === 'pending' && $counts[$status] > 0 ? 'is-attention' : '' ?>"
           href="<?= e(url('admin/orders.php?status=' . $status)) ?>"
           <?= $filter === $status ? 'aria-current="page"' : '' ?>>
            <span class="admin-stat-value"><?= (int) $counts[$status] ?></span>
            <span class="admin-stat-label"><?= e(ucfirst($status)) ?></span>
        </a>
    <?php endforeach; ?>

</nav>

<h2>
    <?= $filter !== '' ? e(ucfirst($filter)) . ' orders' : 'All customer orders' ?>
</h2>

<?php if (empty($orders)): ?>

    <div class="card">
        <p>
            <?= $filter !== ''
                ? 'There are no ' . e($filter) . ' orders.'
                : 'No orders have been placed yet.' ?>
        </p>
    </div>

<?php else: ?>

    <?php foreach ($orders as $order): ?>
        <?php $order_items = $items_by_order[$order['id']] ?? []; ?>

        <article class="admin-order">

            <!-- One line: number, date, status, total -->
            <header class="admin-order-head">
                <h3>Order #<?= (int) $order['id'] ?></h3>
                <span class="admin-order-date">
                    <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?>
                </span>
                <span class="admin-status is-<?= e($order['status']) ?>">
                    <?= e(ucfirst($order['status'])) ?>
                </span>
                <span class="admin-order-total"><?= e(format_price($order['total'])) ?></span>
            </header>

            <!-- Delivery details -->
            <dl class="admin-order-details">
                <div>
                    <dt>Customer</dt>
                    <dd><?= e($order['customer_name']) ?></dd>
                </div>
                <div>
                    <dt>Phone</dt>
                    <dd><?= e($order['phone']) ?></dd>
                </div>
                <div>
                    <dt>Delivery date</dt>
                    <dd><?= e($order['delivery_date'] ?? 'Not specified') ?></dd>
                </div>
                <div class="admin-order-wide">
                    <dt>Address</dt>
                    <dd><?= e($order['address']) ?></dd>
                </div>
                <?php if (!empty($order['note'])): ?>
                    <div class="admin-order-wide">
                        <dt>Note</dt>
                        <dd><?= e($order['note']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <!-- Items -->
            <?php if (empty($order_items)): ?>

                <p class="admin-order-empty">No items found.</p>

            <?php else: ?>

                <table class="admin-table admin-order-items">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Qty</th>
                            <th scope="col">Price</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td><?= e($item['item_name']) ?></td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td><?= e(format_price($item['unit_price'])) ?></td>
                                <td><?= e(format_price((float) $item['unit_price'] * (int) $item['quantity'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

            <!-- Update order status (POST + CSRF; allowed values checked on the server) -->
            <form method="POST" action="<?= e(url('admin/orders.php')) ?>" class="admin-order-form">

                <?= csrf_field() ?>

                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <input type="hidden" name="filter" value="<?= e($filter) ?>">

                <label for="status-<?= (int) $order['id'] ?>">Change status:</label>

                <select name="status" id="status-<?= (int) $order['id'] ?>" required>
                    <?php foreach ($allowed_statuses as $status): ?>
                        <option
                            value="<?= e($status) ?>"
                            <?= $order['status'] === $status ? 'selected' : '' ?>
                        >
                            <?= e(ucfirst($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn-primary">Update</button>

            </form>

        </article>

    <?php endforeach; ?>

<?php endif; ?>

<?php require __DIR__ . '/_nav_end.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

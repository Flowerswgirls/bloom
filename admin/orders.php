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

$page_title = 'Manage Orders';

$extra_css = 'admin.css';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section class="container">

    <h1>Manage Orders</h1>
    <p>View customer orders and manage their statuses.</p>

    <!-- Order statistics -->
    <div class="card">
        <h2>Order Overview</h2>

        <p>Total Orders: <strong><?= (int) $total_orders ?></strong></p>
        <?php foreach ($allowed_statuses as $status): ?>
            <p><?= e(ucfirst($status)) ?>: <strong><?= (int) $counts[$status] ?></strong></p>
        <?php endforeach; ?>
    </div>

    <!-- Status filter (GET, so the filter shows in the URL) -->
    <form method="GET" action="<?= e(url('admin/orders.php')) ?>" class="card">

        <label for="status-filter">Show orders:</label>

        <select name="status" id="status-filter">
            <option value="">All statuses (<?= (int) $total_orders ?>)</option>
            <?php foreach ($allowed_statuses as $status): ?>
                <option
                    value="<?= e($status) ?>"
                    <?= $filter === $status ? 'selected' : '' ?>
                >
                    <?= e(ucfirst($status)) ?> (<?= (int) $counts[$status] ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn">Filter</button>

        <?php if ($filter !== ''): ?>
            <a href="<?= e(url('admin/orders.php')) ?>">Clear filter</a>
        <?php endif; ?>

    </form>

    <h2>
        <?= $filter !== '' ? e(ucfirst($filter)) . ' Orders' : 'All Customer Orders' ?>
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

            <div class="card">

                <h3>Order #<?= (int) $order['id'] ?></h3>

                <p>
                    <strong>Customer:</strong>
                    <?= e($order['customer_name']) ?>
                </p>

                <p>
                    <strong>Phone:</strong>
                    <?= e($order['phone']) ?>
                </p>

                <p>
                    <strong>Address:</strong>
                    <?= e($order['address']) ?>
                </p>

                <p>
                    <strong>Order Date:</strong>
                    <?= e($order['created_at']) ?>
                </p>

                <p>
                    <strong>Delivery Date:</strong>
                    <?= e($order['delivery_date'] ?? 'Not specified') ?>
                </p>

                <p>
                    <strong>Note:</strong>
                    <?= e($order['note'] ?: 'No additional note') ?>
                </p>

                <h4>Order Items</h4>

                <?php
                $order_items = $items_by_order[$order['id']] ?? [];
                ?>

                <?php if (empty($order_items)): ?>

                    <p>No items found.</p>

                <?php else: ?>

                    <ul>
                        <?php foreach ($order_items as $item): ?>
                            <li>
                                <?= e($item['item_name']) ?>
                                —
                                <?= (int) $item['quantity'] ?> ×
                                <?= e(format_price($item['unit_price'])) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                <?php endif; ?>

                <p>
                    <strong>Total:</strong>
                    <?= e(format_price($order['total'])) ?>
                </p>

                <p>
                    <strong>Current Status:</strong>
                    <?= e(ucfirst($order['status'])) ?>
                </p>

                <!-- Update order status -->
                <form method="POST" action="<?= e(url('admin/orders.php')) ?>">

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="order_id"
                        value="<?= (int) $order['id'] ?>"
                    >

                    <input type="hidden" name="filter" value="<?= e($filter) ?>">

                    <label for="status-<?= (int) $order['id'] ?>">
                        Update Status:
                    </label>

                    <select
                        name="status"
                        id="status-<?= (int) $order['id'] ?>"
                        required
                    >
                        <?php foreach ($allowed_statuses as $status): ?>
                            <option
                                value="<?= e($status) ?>"
                                <?= $order['status'] === $status ? 'selected' : '' ?>
                            >
                                <?= e(ucfirst($status)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-primary">
                        Update Order
                    </button>

                </form>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/_nav_end.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

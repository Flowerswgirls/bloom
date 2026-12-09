
<?php
/**
 * Admin Order Management
 * Owner: Member 4
 *
 * Allows admins to view customer orders and update order statuses.
 */

require_once __DIR__ . '/../includes/auth.php';

require_admin();

$pdo = db();

// Available order statuses from the database ENUM.
$allowed_statuses = [
    'pending',
    'confirmed',
    'delivered',
    'cancelled'
];

// Handle order status updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $order_id = validate_int(post_str('order_id'), 1);
    $new_status = post_str('status');

    if ($order_id === null || !in_array($new_status, $allowed_statuses, true)) {
        set_flash('error', 'Invalid order or status.');
        redirect('admin/orders.php');
    }

    $stmt = $pdo->prepare(
        'UPDATE orders SET status = :status WHERE id = :id'
    );

    $stmt->execute([
        'status' => $new_status,
        'id' => $order_id
    ]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Order status updated successfully.');
    } else {
        // The order may already have this status.
        set_flash('info', 'No changes were made to this order.');
    }

    redirect('admin/orders.php');
}

// Get all orders, newest first.
$stmt = $pdo->query(
    'SELECT *
     FROM orders
     ORDER BY created_at DESC'
);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all order items.
$stmt = $pdo->query(
    'SELECT *
     FROM order_items
     ORDER BY order_id'
);

$all_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group order items by order ID.
$items_by_order = [];

foreach ($all_items as $item) {
    $items_by_order[$item['order_id']][] = $item;
}

// Calculate order statistics.
$total_orders = count($orders);
$pending_orders = 0;
$confirmed_orders = 0;
$delivered_orders = 0;
$cancelled_orders = 0;

foreach ($orders as $order) {
    switch ($order['status']) {
        case 'pending':
            $pending_orders++;
            break;
        case 'confirmed':
            $confirmed_orders++;
            break;
        case 'delivered':
            $delivered_orders++;
            break;
        case 'cancelled':
            $cancelled_orders++;
            break;
    }
}

$page_title = 'Manage Orders';

require __DIR__ . '/../includes/header.php';
?>

<section class="container">

    <h1>Manage Orders</h1>
    <p>View customer orders and manage their statuses.</p>

    <?php show_flash(); ?>

    <!-- Order statistics -->
    <div class="card">
        <h2>Order Overview</h2>

        <p>Total Orders: <strong><?= $total_orders ?></strong></p>
        <p>Pending: <strong><?= $pending_orders ?></strong></p>
        <p>Confirmed: <strong><?= $confirmed_orders ?></strong></p>
        <p>Delivered: <strong><?= $delivered_orders ?></strong></p>
        <p>Cancelled: <strong><?= $cancelled_orders ?></strong></p>
    </div>

    <h2>All Customer Orders</h2>

    <?php if (empty($orders)): ?>

        <div class="card">
            <p>No orders have been placed yet.</p>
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
                                <?= number_format((float) $item['unit_price'], 2) ?> KGS
                            </li>
                        <?php endforeach; ?>
                    </ul>

                <?php endif; ?>

                <p>
                    <strong>Total:</strong>
                    <?= number_format((float) $order['total'], 2) ?> KGS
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

<?php require __DIR__ . '/../includes/footer.php'; ?>

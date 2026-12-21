<?php
/**
 * Bloom — My Orders
 * Displays the order history of the currently logged-in customer.
 */

// Load shared authentication, database and helper functions.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in customers can view their order history.
require_login();

// Admins do not shop: they see every customer order in the admin panel.
if (is_admin()) {
    set_flash('info', 'Admins manage all customer orders in the admin panel.');
    redirect('admin/orders.php');
}

$pdo = db();

// Get the ID of the currently logged-in user.
$loggedInUser = current_user();
$userId = $loggedInUser['id'];

// --------------------------------------------------
// 0. Cancel an order (POST + CSRF). Only the customer's own orders,
//    and only while they are still pending (not yet confirmed by the shop).
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require __DIR__ . '/_order_cancel.php';

    $cancelId = validate_int(post_str('cancel_order_id'), 1);

    if ($cancelId !== null && cancel_order($cancelId, $userId, ['pending'])) {
        set_flash('success', 'Order #' . $cancelId . ' was cancelled.');
    } else {
        // Wrong id, someone else's order, or already confirmed: same message,
        // so nobody can find out which order numbers exist.
        set_flash('error', 'This order can no longer be cancelled. Please contact us.');
    }

    redirect('pages/orders.php');
}

// --------------------------------------------------
// 1. Load the customer's orders from the database.
// --------------------------------------------------

// The user_id condition ensures customers cannot see
// orders belonging to other accounts.
$orderQuery = $pdo->prepare(
    'SELECT id, created_at, total, status, customer_name, phone, address, delivery_date, note
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC'
);

$orderQuery->execute([$userId]);

$orders = $orderQuery->fetchAll();

// --------------------------------------------------
// 2. Load the items belonging to each order.
// --------------------------------------------------

$itemQuery = $pdo->prepare(
    'SELECT item_name, unit_price, quantity
     FROM order_items
     WHERE order_id = ?
     ORDER BY id ASC'
);

foreach ($orders as &$order) {

    // Retrieve the items for the current order.
    $itemQuery->execute([(int) $order['id']]);

    $order['items'] = $itemQuery->fetchAll();
}

// Release the reference used by the foreach loop.
unset($order);

// --------------------------------------------------
// 3. Calculate order summary information.
// --------------------------------------------------

// Count the customer's actual orders.
$totalOrders = count($orders);

// Calculate the total amount spent.
$totalSpent = 0;

foreach ($orders as $order) {
    // Cancelled orders were not paid, so they don't count.
    if ($order['status'] !== 'cancelled') {
        $totalSpent += (float) $order['total'];
    }
}

// --------------------------------------------------
// 4. Convert database statuses into readable labels.
// --------------------------------------------------

function getOrderStatus(string $status): string
{
    $statuses = [
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    // Return a safe fallback for an unexpected status.
    return $statuses[$status] ?? 'Unknown';
}

/** Format an amount in som, the same way as the rest of the shop. */
function orderMoney($amount): string
{
    return number_format((float) $amount, 2) . ' сом';
}

// Set the title for the shared header and load this page's styles.
$page_title = 'My Orders';
$extra_css = 'account.css';

// Load the shared navigation and page layout, then the account menu.
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_account_nav.php';
?>

<h1>My orders</h1>

<?php if (empty($orders)): ?>

    <!-- Display a message when the customer has no orders. -->
    <div class="card">
        <p>You haven't placed any orders yet.</p>

        <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">
            Browse Flowers
        </a>
    </div>

<?php else: ?>

    <!-- Order summary -->
    <p class="order-summary">
        <span>Orders: <strong><?= (int) $totalOrders ?></strong></span>
        <span>Total spent: <strong><?= e(orderMoney($totalSpent)) ?></strong></span>
    </p>

    <!-- Order history: one card per order, one table row per item. -->
    <?php foreach ($orders as $order): ?>

        <article class="order-card">

            <header class="order-card-head">
                <h2>Order #<?= (int) $order['id'] ?></h2>

                <span class="order-card-date">
                    <?= e(date('d M Y', strtotime($order['created_at']))) ?>
                </span>

                <!-- Display the actual database order status. -->
                <span class="status-pill is-<?= e($order['status']) ?>">
                    <?= e(getOrderStatus($order['status'])) ?>
                </span>

                <!-- Total amount saved when this order was placed. -->
                <span class="order-card-total"><?= e(orderMoney($order['total'])) ?></span>
            </header>

            <?php if (empty($order['items'])): ?>

                <p class="order-items-empty">No order items were found.</p>

            <?php else: ?>

                <!-- Products and custom bouquets in this order -->
                <table class="order-items">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Qty</th>
                            <th scope="col">Price</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td><?= e($item['item_name']) ?></td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td><?= e(orderMoney($item['unit_price'])) ?></td>
                                <td><?= e(orderMoney((float) $item['unit_price'] * (int) $item['quantity'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

            <!-- How far the order is (a cancelled order has no next step). -->
            <?php if ($order['status'] !== 'cancelled'): ?>
                <?php
                $steps = ['pending', 'confirmed', 'delivered'];
                $currentStep = (int) array_search($order['status'], $steps, true);
                ?>
                <ol class="order-progress" aria-label="Order progress">
                    <?php foreach ($steps as $i => $step): ?>
                        <li class="<?= $i <= $currentStep ? 'is-done' : '' ?>" <?= $i === $currentStep ? 'aria-current="step"' : '' ?>>
                            <?= e(getOrderStatus($step)) ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <!-- Where and when the order is delivered. -->
            <dl class="order-delivery">
                <div>
                    <dt>Delivery date</dt>
                    <dd><?= e(date('d M Y', strtotime($order['delivery_date']))) ?></dd>
                </div>
                <div>
                    <dt>Address</dt>
                    <dd><?= e($order['address']) ?></dd>
                </div>
                <div>
                    <dt>Recipient</dt>
                    <dd><?= e($order['customer_name']) ?>, <?= e($order['phone']) ?></dd>
                </div>
                <?php if ((string) $order['note'] !== ''): ?>
                    <div>
                        <dt>Note</dt>
                        <dd><?= e($order['note']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <?php if ($order['status'] === 'pending'): ?>
                <!-- Pending orders can still be cancelled by the customer. -->
                <form method="post" action="<?= e(url('pages/orders.php')) ?>" class="order-card-actions"
                      onsubmit="return confirm('Cancel this order? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cancel_order_id" value="<?= (int) $order['id'] ?>">
                    <span>Changed your mind? You can cancel until the shop confirms the order.</span>
                    <button type="submit" class="btn btn-link-danger">Cancel order</button>
                </form>
            <?php endif; ?>

        </article>

    <?php endforeach; ?>

<?php endif; ?>

<?php
// Close the account menu, then load the shared footer.
require __DIR__ . '/_account_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';


<?php
/**
 * Bloom — My Orders
 * Displays the order history of the currently logged-in customer.
 */

// Load shared authentication, database and helper functions.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in customers can view their order history.
require_login();

$pdo = db();

// Get the ID of the currently logged-in user.
$loggedInUser = current_user();
$userId = $loggedInUser['id'];

// --------------------------------------------------
// 1. Load the customer's orders from the database.
// --------------------------------------------------

// The user_id condition ensures customers cannot see
// orders belonging to other accounts.
$orderQuery = $pdo->prepare(
    'SELECT id, created_at, total, status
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
    $totalSpent += (float) $order['total'];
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

// Set the title for Bloom's shared header.
$page_title = 'My Orders';

// Load the shared navigation and page layout.
require_once __DIR__ . '/../includes/header.php';
?>

<h1>My Orders</h1>

<p>View your order history and track your purchases.</p>

<!-- Order summary -->
<section class="card">

    <h2>Order Summary</h2>

    <p>
        Total orders:
        <strong><?= (int) $totalOrders ?></strong>
    </p>

    <p>
        Total spent:
        <strong><?= number_format($totalSpent, 2) ?> сом</strong>
    </p>

</section>

<!-- Order history -->
<section>

    <h2>Order History</h2>

    <?php if (empty($orders)): ?>

        <!-- Display a message when the customer has no orders. -->
        <div class="card">
            <p>You haven't placed any orders yet.</p>

            <a href="<?= e(url('pages/catalog.php')) ?>"
               class="btn btn-primary">
                Browse Flowers
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <article class="card">

                <!-- Basic order information -->
                <h3>Order #<?= (int) $order['id'] ?></h3>

                <p>
                    Date:
                    <strong>
                        <?= e(date('d M Y', strtotime($order['created_at']))) ?>
                    </strong>
                </p>

                <!-- Display the actual database order status. -->
                <p>
                    Status:
                    <strong>
                        <?= e(getOrderStatus($order['status'])) ?>
                    </strong>
                </p>

                <hr>

                <!-- Products and custom bouquets in this order -->
                <h4>Order Items</h4>

                <?php if (empty($order['items'])): ?>

                    <p>No order items were found.</p>

                <?php else: ?>

                    <?php foreach ($order['items'] as $item): ?>

                        <div>

                            <p>
                                <strong><?= e($item['item_name']) ?></strong>
                            </p>

                            <p>
                                Quantity:
                                <?= (int) $item['quantity'] ?>
                            </p>

                            <p>
                                Unit price:
                                <?= number_format((float) $item['unit_price'], 2) ?> сом
                            </p>

                            <p>
                                Subtotal:
                                <?= number_format(
                                    (float) $item['unit_price'] * (int) $item['quantity'],
                                    2
                                ) ?> сом
                            </p>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <hr>

                <!-- Total amount saved when this order was placed. -->
                <p>
                    Order total:
                    <strong>
                        <?= number_format((float) $order['total'], 2) ?> сом
                    </strong>
                </p>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<?php
// Load Bloom's shared footer.
require_once __DIR__ . '/../includes/footer.php';
?>

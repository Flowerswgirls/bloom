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

/** Address of this page, keeping a valid status filter and the search text. */
function admin_orders_path(string $filter, string $search = ''): string
{
    $query = [];
    if ($filter !== '') {
        $query['status'] = $filter;
    }
    if ($search !== '') {
        $query['q'] = $search;
    }
    return 'admin/orders.php' . ($query ? '?' . http_build_query($query) : '');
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
    $return_search = mb_substr(post_str('q'), 0, 80);

    // Allowed values are checked on the server, not only in the <select>.
    if ($order_id === null || !in_array($new_status, $allowed_statuses, true)) {
        set_flash('error', 'Invalid order or status.');
        redirect(admin_orders_path($return_filter, $return_search));
    }

    // Cancelling returns the bouquets to stock (same function as My orders).
    if ($new_status === 'cancelled') {
        require __DIR__ . '/../pages/_order_cancel.php';

        if (cancel_order($order_id, null, ['pending', 'confirmed', 'delivered'])) {
            set_flash('success', 'Order #' . $order_id . ' was cancelled and its bouquets are back in stock.');
        } else {
            set_flash('info', 'No changes were made to this order.');
        }

        redirect(admin_orders_path($return_filter, $return_search));
    }

    // A cancelled order stays cancelled: its bouquets are already back in
    // stock and may have been sold again.
    $stmt = $pdo->prepare(
        "UPDATE orders SET status = :status WHERE id = :id AND status <> 'cancelled'"
    );

    $stmt->execute([
        'status' => $new_status,
        'id' => $order_id
    ]);

    $current = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
    $current->execute([$order_id]);
    if ($current->fetchColumn() === 'cancelled') {
        set_flash('error', 'Order #' . $order_id . ' is cancelled and cannot be reopened. Ask the customer to order again.');
        redirect(admin_orders_path($return_filter, $return_search));
    }

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Order #' . $order_id . ' is now ' . ucfirst($new_status) . '.');
    } else {
        // The order may already have this status.
        set_flash('info', 'No changes were made to this order.');
    }

    redirect(admin_orders_path($return_filter, $return_search));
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

// Search text from the URL (?q=...): an order number ("12" or "#12"),
// or part of the customer's name or phone number (7+ digits).
$search = mb_substr(get_str('q'), 0, 80);

// Build the WHERE part from the status filter and the search.
// Values always go in as ? parameters, never into the SQL text.
$where = [];
$params = [];

if ($filter !== '') {
    $where[] = 'status = ?';
    $params[] = $filter;
}

if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $orderNumber = ltrim($search, '#');

    if (ctype_digit($orderNumber) && strlen($orderNumber) <= 6) {
        // A short number ("3", "#3") is an order number.
        $where[] = 'id = ?';
        $params[] = (int) $orderNumber;
    } else {
        // Anything else: part of the name or the phone number.
        // Spaces are ignored in phone numbers: "555123" finds "+996 555 123 456".
        $where[] = '(customer_name LIKE ? OR REPLACE(phone, \' \', \'\') LIKE ?)';
        $params[] = $like;
        $params[] = '%' . addcslashes(str_replace(' ', '', $search), '%_\\') . '%';
    }
}

// Get the orders to show, newest first.
$stmt = $pdo->prepare(
    'SELECT *
     FROM orders'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . '
     ORDER BY created_at DESC, id DESC'
);
$stmt->execute($params);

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

<div class="admin-page-head">
    <div>
        <h1>Orders</h1>
        <p>View customer orders and manage their statuses.</p>
    </div>
</div>

<!-- Status cards: same style as the dashboard. Each card is a filter (GET ?status=...). -->
<nav class="admin-stats admin-stats-filter" aria-label="Filter orders by status">

    <a class="admin-stat <?= $filter === '' ? 'is-selected' : '' ?>"
       href="<?= e(url(admin_orders_path('', $search))) ?>"
       <?= $filter === '' ? 'aria-current="page"' : '' ?>>
        <span class="admin-stat-value"><?= (int) $total_orders ?></span>
        <span class="admin-stat-label">All orders</span>
    </a>

    <?php foreach ($allowed_statuses as $status): ?>
        <a class="admin-stat
                  <?= $filter === $status ? 'is-selected' : '' ?>
                  <?= $status === 'pending' && $counts[$status] > 0 ? 'is-attention' : '' ?>"
           href="<?= e(url(admin_orders_path($status, $search))) ?>"
           <?= $filter === $status ? 'aria-current="page"' : '' ?>>
            <span class="admin-stat-value"><?= (int) $counts[$status] ?></span>
            <span class="admin-stat-label"><?= e(ucfirst($status)) ?></span>
        </a>
    <?php endforeach; ?>

</nav>

<!-- Search by order number, customer name or phone (GET, keeps the status filter). -->
<form class="admin-search" method="GET" action="<?= e(url('admin/orders.php')) ?>" role="search">
    <?php if ($filter !== ''): ?>
        <input type="hidden" name="status" value="<?= e($filter) ?>">
    <?php endif; ?>

    <label for="order-search" class="visually-hidden">Search orders</label>
    <input type="search" id="order-search" name="q" value="<?= e($search) ?>" maxlength="80"
           placeholder="Order number, customer name or phone">

    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search !== ''): ?>
        <a class="btn btn-secondary" href="<?= e(url(admin_orders_path($filter))) ?>">Clear</a>
    <?php endif; ?>
</form>

<h2>
    <?= $filter !== '' ? e(ucfirst($filter)) . ' orders' : 'All customer orders' ?>
    <?php if ($search !== ''): ?>
        <span class="admin-search-note">matching “<?= e($search) ?>” (<?= count($orders) ?>)</span>
    <?php endif; ?>
</h2>

<?php if (empty($orders)): ?>

    <p class="empty-note">
        <?php if ($search !== ''): ?>
            No orders match “<?= e($search) ?>”.
            <a href="<?= e(url(admin_orders_path($filter))) ?>">Show all</a>
        <?php elseif ($filter !== ''): ?>
            There are no <?= e($filter) ?> orders.
        <?php else: ?>
            No orders have been placed yet.
        <?php endif; ?>
    </p>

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

            <?php
            // The usual next step for this order, offered as one button.
            $nextStep = [
                'pending'   => ['confirmed', 'Confirm order'],
                'confirmed' => ['delivered', 'Mark as delivered'],
            ][$order['status']] ?? null;
            ?>

            <?php if ($order['status'] === 'cancelled'): ?>

                <p class="admin-order-form admin-order-closed">
                    Cancelled. Its bouquets are back in stock, so it can't be reopened.
                </p>

            <?php else: ?>

                <div class="admin-order-form">

                    <?php if ($nextStep !== null): ?>
                        <!-- Quick button: the next step in one click (POST + CSRF). -->
                        <form method="POST" action="<?= e(url('admin/orders.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <input type="hidden" name="filter" value="<?= e($filter) ?>">
                            <input type="hidden" name="q" value="<?= e($search) ?>">
                            <input type="hidden" name="status" value="<?= e($nextStep[0]) ?>">
                            <button type="submit" class="btn btn-primary">✓ <?= e($nextStep[1]) ?></button>
                        </form>
                    <?php endif; ?>

                    <!-- Any other status (POST + CSRF; allowed values checked on the server) -->
                    <form method="POST" action="<?= e(url('admin/orders.php')) ?>" class="admin-order-status"
                          onsubmit="return this.status.value !== 'cancelled' || confirm('Cancel this order? Its bouquets go back to stock and it cannot be reopened.');">

                        <?= csrf_field() ?>

                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="filter" value="<?= e($filter) ?>">
                        <input type="hidden" name="q" value="<?= e($search) ?>">

                        <label for="status-<?= (int) $order['id'] ?>">or set status:</label>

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

                        <button type="submit" class="btn btn-secondary">Update</button>

                    </form>

                </div>

            <?php endif; ?>

        </article>

    <?php endforeach; ?>

<?php endif; ?>

<?php require __DIR__ . '/_nav_end.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>


<?php

// --------------------------------------------------
// 1. temporary order data
// Later, we will retrieve this information from MySQL.
// --------------------------------------------------

$orders = [

    // First example order
    [
        'id' => 1001,
        'date' => '2026-11-20',
        'total' => 4500,
        'status' => 'Processing',
        'items' => [
            [
                'name' => 'Spring Romance',
                'quantity' => 1,
                'price' => 4500
            ]
        ]
    ],

    // Second example order with two products
    [
        'id' => 1002,
        'date' => '2026-11-15',
        'total' => 7700,
        'status' => 'Completed',
        'items' => [
            [
                'name' => 'Summer Garden',
                'quantity' => 2,
                'price' => 3200
            ],
            [
                'name' => 'White Roses',
                'quantity' => 1,
                'price' => 1300
            ]
        ]
    ],

    // Third example order
    [
        'id' => 1003,
        'date' => '2026-11-10',
        'total' => 5500,
        'status' => 'Pending',
        'items' => [
            [
                'name' => 'Elegant White',
                'quantity' => 1,
                'price' => 5500
            ]
        ]
    ]

];


// --------------------------------------------------
// 2. helper functions
// --------------------------------------------------

// Escape values before displaying them in HTML.
// This helps protect the page against XSS attacks.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}


// Return a readable label and CSS class for each status.
function getOrderStatus($status)
{
    // Available order statuses and their CSS classes.
    $statuses = [
        'Pending' => [
            'label' => 'Pending',
            'class' => 'pending'
        ],
        'Processing' => [
            'label' => 'Processing',
            'class' => 'processing'
        ],
        'Completed' => [
            'label' => 'Completed',
            'class' => 'completed'
        ],
        'Cancelled' => [
            'label' => 'Cancelled',
            'class' => 'cancelled'
        ]
    ];

    // If a status is unknown, display Pending as a fallback.
    return $statuses[$status] ?? $statuses['Pending'];
}


// --------------------------------------------------
// 3. calculate order summary
// --------------------------------------------------

// Count how many orders the customer has.
$totalOrders = count($orders);

// Calculate the total amount spent across all orders.
$totalSpent = 0;

foreach ($orders as $order) {
    $totalSpent += $order['total'];
}

?>

<!-- --------------------------------------------------
     4. my orders page
--------------------------------------------------- -->

<main>

    <h1>My Orders</h1>

    <p>View your order history and track your purchases.</p>


    <!-- ORDER SUMMARY -->

    <section>

        <h2>Order Summary</h2>

        <p>
            Total orders:
            <strong><?= $totalOrders ?></strong>
        </p>

        <p>
            Total spent:
            <strong><?= number_format($totalSpent) ?> сом</strong>
        </p>

    </section>


    <!-- order history -->

    <section>

        <h2>Order History</h2>

        <!-- Check whether the customer has any orders -->
        <?php if (empty($orders)): ?>

            <p>You haven't placed any orders yet.</p>

        <?php else: ?>

            <!-- Display each order separately -->
            <?php foreach ($orders as $order): ?>

                <article>

                    <!-- Basic order information -->

                    <h3>Order #<?= e($order['id']) ?></h3>

                    <p>
                        Date:
                        <?= e($order['date']) ?>
                    </p>

                    <!-- Display the order status -->
                    <?php
                    $statusInfo = getOrderStatus($order['status']);
                    ?>

                    <p>
                        Status:

                        <span class="<?= e($statusInfo['class']) ?>">
                            <?= e($statusInfo['label']) ?>
                        </span>
                    </p>

                    <hr>

                    <!-- Products included in this order -->

                    <h4>Order Items</h4>

                    <?php foreach ($order['items'] as $item): ?>

                        <div>

                            <p>
                                Bouquet:
                                <?= e($item['name']) ?>
                            </p>

                            <p>
                                Quantity:
                                <?= (int) $item['quantity'] ?>
                            </p>

                            <p>
                                Price:
                                <?= number_format($item['price']) ?> сом
                            </p>

                        </div>

                    <?php endforeach; ?>

                    <!-- Total price of the current order -->

                    <p>
                        Order total:
                        <strong>
                            <?= number_format($order['total']) ?> сом
                        </strong>
                    </p>

                </article>

                <hr>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>
<?php
/**
 * Order helpers. Owner: Aitunuk (M3).
 * Prices always come from the database, never from the browser.
 */

/**
 * Cart lines: [['type' => 'product'|'custom', 'id', 'name', 'price', 'qty', 'subtotal'], ...]
 */
if (!function_exists('format_price')) {
    /** Format a price in som, for example 45.00 сом. */
    function format_price($amount): string
    {
        return number_format((float) $amount, 2) . ' сом';
    }
}
function cart_lines(): array
{
    $lines = [];
    $cart  = $_SESSION['cart'] ?? [];

    $productQty = (isset($cart['products']) && is_array($cart['products'])) ? $cart['products'] : [];
    if ($productQty) {
        $ids   = array_map('intval', array_keys($productQty));
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt  = db()->prepare("SELECT id, name, price FROM products WHERE id IN ($marks)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $qty     = (int) ($productQty[(int) $row['id']] ?? 0);
            $price   = (float) $row['price'];
            $lines[] = [
                'type'     => 'product',
                'id'       => (int) $row['id'],
                'name'     => (string) $row['name'],
                'price'    => $price,
                'qty'      => $qty,
                'subtotal' => $price * $qty,
            ];
        }
    }

    $customQty = (isset($cart['custom']) && is_array($cart['custom'])) ? $cart['custom'] : [];
    if ($customQty) {
        $ids   = array_map('intval', array_keys($customQty));
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt  = db()->prepare(
            "SELECT cb.id, cb.name, SUM(f.price * i.quantity) AS price
             FROM custom_bouquets cb
             JOIN custom_bouquet_items i ON i.custom_bouquet_id = cb.id
             JOIN flowers f ON f.id = i.flower_id
             WHERE cb.id IN ($marks)
             GROUP BY cb.id, cb.name"
        );
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $qty     = (int) ($customQty[(int) $row['id']] ?? 0);
            $price   = (float) $row['price'];
            $lines[] = [
                'type'     => 'custom',
                'id'       => (int) $row['id'],
                'name'     => (string) $row['name'],
                'price'    => $price,
                'qty'      => $qty,
                'subtotal' => $price * $qty,
            ];
        }
    }

    return array_values(array_filter($lines, function ($line) {
        return $line['qty'] > 0;
    }));
}

/** Sum of all line subtotals. */
function cart_total(array $lines): float
{
    $total = 0.0;
    foreach ($lines as $line) {
        $total += $line['subtotal'];
    }
    return round($total, 2);
}

/**
 * Create an order and its items in one transaction. Returns the new order id.
 * $data keys: customer_name, phone, address, delivery_date, note.
 * Throws RuntimeException with a customer-friendly message if stock is too low.
 */
function create_order(int $userId, array $data, array $lines): int
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        // Check the stock of ready-made bouquets while holding the rows.
        foreach ($lines as $line) {
            if ($line['type'] !== 'product') {
                continue;
            }
            $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
            $stmt->execute([$line['id']]);
            $stock = $stmt->fetchColumn();
            if ($stock === false || (int) $stock < $line['qty']) {
                throw new RuntimeException('Sorry, there is not enough stock for "' . $line['name'] . '".');
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO orders (user_id, customer_name, phone, address, delivery_date, note, total, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([
            $userId,
            $data['customer_name'],
            $data['phone'],
            $data['address'],
            $data['delivery_date'],
            $data['note'] === '' ? null : $data['note'],
            cart_total($lines),
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, custom_bouquet_id, item_name, unit_price, quantity)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

        foreach ($lines as $line) {
            $isProduct = $line['type'] === 'product';
            $itemStmt->execute([
                $orderId,
                $isProduct ? $line['id'] : null,
                $isProduct ? null : $line['id'],
                $line['name'],
                $line['price'],
                $line['qty'],
            ]);
            if ($isProduct) {
                $stockStmt->execute([$line['qty'], $line['id']]);
            }
        }

        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}


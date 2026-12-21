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
        $stmt  = db()->prepare("SELECT id, name, price, image FROM products WHERE id IN ($marks)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $row) {
            $qty     = (int) ($productQty[(int) $row['id']] ?? 0);
            $price   = (float) $row['price'];
            $lines[] = [
                'type'     => 'product',
                'id'       => (int) $row['id'],
                'name'     => (string) $row['name'],
                'image'    => (string) ($row['image'] ?: 'placeholder.jpg'),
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
                'image'    => null,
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

        // Custom bouquets use stems: count how many of each stem the whole
        // order needs (stems per bouquet x number of bouquets).
        $stemsNeeded = [];
        $customQty = [];
        foreach ($lines as $line) {
            if ($line['type'] === 'custom') {
                $customQty[$line['id']] = $line['qty'];
            }
        }
        if ($customQty) {
            $marks = implode(',', array_fill(0, count($customQty), '?'));
            $stmt  = $pdo->prepare(
                "SELECT custom_bouquet_id, flower_id, quantity
                 FROM custom_bouquet_items
                 WHERE custom_bouquet_id IN ($marks)"
            );
            $stmt->execute(array_keys($customQty));
            foreach ($stmt->fetchAll() as $row) {
                $fid = (int) $row['flower_id'];
                $stemsNeeded[$fid] = ($stemsNeeded[$fid] ?? 0)
                    + (int) $row['quantity'] * $customQty[(int) $row['custom_bouquet_id']];
            }
        }

        // Check the stems while holding the rows, the same way as products.
        if ($stemsNeeded) {
            $marks = implode(',', array_fill(0, count($stemsNeeded), '?'));
            $stmt  = $pdo->prepare("SELECT id, name, stock FROM flowers WHERE id IN ($marks) FOR UPDATE");
            $stmt->execute(array_keys($stemsNeeded));
            $flowerRows = [];
            foreach ($stmt->fetchAll() as $row) {
                $flowerRows[(int) $row['id']] = $row;
            }
            foreach ($stemsNeeded as $fid => $qty) {
                if (!isset($flowerRows[$fid]) || (int) $flowerRows[$fid]['stock'] < $qty) {
                    $stemName = $flowerRows[$fid]['name'] ?? 'one of the stems';
                    throw new RuntimeException('Sorry, we don\'t have enough ' . $stemName . ' for your bouquet right now.');
                }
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

        // Take the stems of the custom bouquets out of stock.
        $stemStmt = $pdo->prepare('UPDATE flowers SET stock = stock - ? WHERE id = ?');
        foreach ($stemsNeeded as $fid => $qty) {
            $stemStmt->execute([$qty, $fid]);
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

/**
 * Save a customer's bouquet in one transaction. Returns the new custom_bouquets id.
 * $stems is [flower_id => quantity] straight from $_POST, so every value is validated here.
 * Throws RuntimeException with a customer-friendly message.
 */
function create_custom_bouquet(int $userId, string $name, array $stems): int
{
    if (!validate_length($name, 1, 80)) {
        throw new RuntimeException('Please give your bouquet a name (1 to 80 characters).');
    }

    $wanted = [];
    foreach ($stems as $flowerId => $qty) {
        $fid = validate_int($flowerId, 1);
        $q   = validate_int($qty === '' ? 0 : $qty, 0, 50);
        if ($fid === null || $q === null) {
            throw new RuntimeException('Some stem quantities are not valid.');
        }
        if ($q > 0) {
            $wanted[$fid] = $q;
        }
    }
    if (!$wanted) {
        throw new RuntimeException('Choose at least one stem.');
    }
    if (array_sum($wanted) > 100) {
        throw new RuntimeException('A bouquet can have at most 100 stems.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $ids   = array_keys($wanted);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt  = $pdo->prepare("SELECT id, name, stock FROM flowers WHERE id IN ($marks)");
        $stmt->execute($ids);

        $stock = [];
        $stemNames = [];
        foreach ($stmt->fetchAll() as $row) {
            $stock[(int) $row['id']] = (int) $row['stock'];
            $stemNames[(int) $row['id']] = (string) $row['name'];
        }
        foreach ($wanted as $fid => $q) {
            if (!isset($stock[$fid])) {
                throw new RuntimeException('One of the stems does not exist any more.');
            }
            if ($stock[$fid] < $q) {
                throw new RuntimeException('Sorry, we have only ' . $stock[$fid] . ' of ' . $stemNames[$fid] . ' left.');
            }
        }

        // The same bouquet again (same name, same stems)? Reuse it, so
        // "Add to cart" twice doesn't fill Saved bouquets with copies.
        $existing = $pdo->prepare('SELECT id FROM custom_bouquets WHERE user_id = ? AND name = ?');
        $existing->execute([$userId, $name]);
        $itemsOf = $pdo->prepare('SELECT flower_id, quantity FROM custom_bouquet_items WHERE custom_bouquet_id = ?');
        ksort($wanted);
        foreach ($existing->fetchAll(PDO::FETCH_COLUMN) as $existingId) {
            $itemsOf->execute([(int) $existingId]);
            $have = [];
            foreach ($itemsOf->fetchAll() as $row) {
                $have[(int) $row['flower_id']] = (int) $row['quantity'];
            }
            ksort($have);
            if ($have === $wanted) {
                $pdo->commit();
                return (int) $existingId;
            }
        }

        $stmt = $pdo->prepare('INSERT INTO custom_bouquets (user_id, name) VALUES (?, ?)');
        $stmt->execute([$userId, $name]);
        $bouquetId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare(
            'INSERT INTO custom_bouquet_items (custom_bouquet_id, flower_id, quantity) VALUES (?, ?, ?)'
        );
        foreach ($wanted as $fid => $q) {
            $itemStmt->execute([$bouquetId, $fid, $q]);
        }

        $pdo->commit();
        return $bouquetId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}


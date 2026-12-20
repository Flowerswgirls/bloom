<?php
/**
 * Cancelling an order (used by My orders and by Admin → Orders).
 * Owner: Aruuke (M4).
 *
 * Checkout takes ready-made bouquets out of stock (products.stock), so a
 * cancelled order puts them back. Everything happens in one transaction,
 * so the status and the stock always change together.
 */

// This file only holds a function; opened directly it is "not found".
if (!function_exists('db')) {
    http_response_code(404);
    exit;
}

/**
 * Cancel an order and return its bouquets to stock.
 *
 * $userId:          only cancel if the order belongs to this customer
 *                   (null = admin, any order).
 * $allowedStatuses: the order must currently have one of these statuses.
 *
 * Returns true when the order was cancelled, false when it was not found,
 * belongs to someone else, or has a status that cannot be cancelled.
 */
function cancel_order(int $orderId, ?int $userId, array $allowedStatuses): bool
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        // Lock the order row so two cancels at the same time can't both
        // return the stock.
        $sql = 'SELECT status FROM orders WHERE id = ?' . ($userId !== null ? ' AND user_id = ?' : '') . ' FOR UPDATE';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($userId !== null ? [$orderId, $userId] : [$orderId]);
        $status = $stmt->fetchColumn();

        if ($status === false || !in_array($status, $allowedStatuses, true)) {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")
            ->execute([$orderId]);

        // Put the ready-made bouquets back in stock. Custom bouquets are
        // made from stems and never reduced product stock. A product that
        // was deleted since is simply skipped by the JOIN.
        // Quantities are summed per product first, so a product listed on
        // two lines of the same order is returned in full.
        $pdo->prepare(
            'UPDATE products p
             JOIN (
                 SELECT product_id, SUM(quantity) AS qty
                 FROM order_items
                 WHERE order_id = ? AND product_id IS NOT NULL
                 GROUP BY product_id
             ) returned ON returned.product_id = p.id
             SET p.stock = p.stock + returned.qty'
        )->execute([$orderId]);

        // Custom bouquets took stems out of stock at checkout: put them back
        // (stems per bouquet x number of bouquets). If the customer deleted
        // the saved bouquet since, its stems can't be known any more.
        $pdo->prepare(
            'UPDATE flowers f
             JOIN (
                 SELECT i.flower_id, SUM(i.quantity * oi.quantity) AS qty
                 FROM order_items oi
                 JOIN custom_bouquet_items i ON i.custom_bouquet_id = oi.custom_bouquet_id
                 WHERE oi.order_id = ?
                 GROUP BY i.flower_id
             ) returned ON returned.flower_id = f.id
             SET f.stock = f.stock + returned.qty'
        )->execute([$orderId]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

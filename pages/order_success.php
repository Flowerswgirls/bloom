<?php
require_once __DIR__ . '/../includes/auth.php';

require_login();

$orderId = validate_int($_GET['id'] ?? null, 1);
if ($orderId === null) {
    show_404();
}

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$orderId, (int) current_user()['id']]);
$order = $stmt->fetch();
if (!$order) {
    show_404();
}

$stmt = db()->prepare('SELECT item_name, unit_price, quantity FROM order_items WHERE order_id = ?');
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$page_title = 'Order confirmed';
$extra_css  = 'builder.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="container order-success">
  <h1>Thank you! Your order is confirmed</h1>
  <p>Order number: <strong>#<?= (int) $order['id'] ?></strong> (status: <?= e($order['status']) ?>)</p>
  <p>Delivery on <?= e($order['delivery_date']) ?> to <?= e($order['address']) ?>.</p>

  <table class="cart-table">
    <thead>
      <tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['item_name']) ?></td>
          <td>$<?= number_format((float) $item['unit_price'], 2) ?></td>
          <td><?= (int) $item['quantity'] ?></td>
          <td>$<?= number_format((float) $item['unit_price'] * (int) $item['quantity'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="cart-total">Total: <strong>$<?= number_format((float) $order['total'], 2) ?></strong></p>

  <p>
    <a href="<?= e(url('pages/orders.php')) ?>">My orders</a>
    <a href="<?= e(url('pages/catalog.php')) ?>">Continue shopping</a>
  </p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>



<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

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

$page_title = 'Thank you for your order — Fialka';
$extra_css  = 'builder.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="container order-success">
  <ol class="steps" aria-label="Order steps">
    <li class="steps-item is-done">1. Cart</li>
    <li class="steps-item is-done">2. Checkout</li>
    <li class="steps-item is-current">3. Confirmation</li>
  </ol>

  <h1>Thank you! We received your order</h1>
  <p>Order number: <strong>#<?= (int) $order['id'] ?></strong> · status: <strong><?= e(ucfirst($order['status'])) ?></strong>.
     We'll confirm it soon. You can follow it in <a href="<?= e(url('pages/orders.php')) ?>">My orders</a>.</p>
  <p>Delivery on <strong><?= e(date('j F Y', strtotime($order['delivery_date']))) ?></strong> to <?= e($order['address']) ?>.</p>
  <p><span class="payment-note">Payment: cash on delivery</span></p>

  <div class="table-scroll">
    <table class="cart-table">
      <thead>
        <tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['item_name']) ?></td>
            <td><?= e(format_price($item['unit_price'])) ?></td>
            <td><?= (int) $item['quantity'] ?></td>
            <td><?= e(format_price((float) $item['unit_price'] * (int) $item['quantity'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="cart-total">Total: <strong><?= e(format_price($order['total'])) ?></strong></p>

  <div class="actions">
    <a href="<?= e(url('pages/orders.php')) ?>" class="btn">My orders</a>
    <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">Continue shopping</a>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>



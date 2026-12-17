<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

require_login();

$lines = cart_lines();
if (!$lines) {
    set_flash('info', 'Your cart is empty.');
    redirect('pages/cart.php');
}
$total = cart_total($lines);

$user   = current_user();
$values = [
    'customer_name' => (string) ($user['name'] ?? ''),
    'phone'         => '',
    'address'       => '',
    'delivery_date' => '',
    'note'          => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($values as $key => $default) {
        $values[$key] = post_str($key);
    }

    if (!validate_length($values['customer_name'], 2, 100)) {
        $errors['customer_name'] = 'Please enter your name (2 to 100 characters).';
    }
    if (!validate_length($values['phone'], 5, 30) || preg_match('/^[0-9+()\-\s]+$/', $values['phone']) !== 1) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }
    if (!validate_length($values['address'], 5, 255)) {
        $errors['address'] = 'Please enter the delivery address (5 to 255 characters).';
    }
    if (!validate_length($values['note'], 0, 500)) {
        $errors['note'] = 'The note can have at most 500 characters.';
    }

    $date = DateTime::createFromFormat('Y-m-d', $values['delivery_date']);
    if (!$date || $date->format('Y-m-d') !== $values['delivery_date']) {
        $errors['delivery_date'] = 'Please choose a delivery date.';
    } else {
        $today = new DateTime('today');
        $limit = (new DateTime('today'))->modify('+30 days');
        if ($date < $today || $date > $limit) {
            $errors['delivery_date'] = 'Choose a date from today up to 30 days ahead.';
        }
    }

    if (!$errors) {
        try {
            $orderId = create_order((int) $user['id'], $values, $lines);
            $_SESSION['cart'] = ['products' => [], 'custom' => []];
            redirect('pages/order_success.php?id=' . $orderId);
        } catch (RuntimeException $ex) {
            $errors['form'] = $ex->getMessage();
        }
    }
}

$page_title = 'Checkout';
$extra_css  = 'builder.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="container checkout">
  <ol class="steps" aria-label="Order steps">
    <li class="steps-item is-done">1. Cart</li>
    <li class="steps-item is-current">2. Checkout</li>
    <li class="steps-item">3. Confirmation</li>
  </ol>

  <h1>Checkout</h1>

  <?php if (isset($errors['form'])): ?>
    <p class="flash flash-error" role="alert"><?= e($errors['form']) ?></p>
  <?php endif; ?>

  <h2>Your order</h2>
  <div class="table-scroll">
    <table class="cart-table">
      <thead>
        <tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>
      </thead>
      <tbody>
        <?php foreach ($lines as $line): ?>
          <tr>
            <td><?= e($line['name']) ?></td>
            <td><?= e(format_price($line['price'])) ?></td>
            <td><?= (int) $line['qty'] ?></td>
            <td><?= e(format_price($line['subtotal'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="cart-total">Total: <strong><?= e(format_price($total)) ?></strong></p>

  <p><span class="payment-note">Payment: cash on delivery</span></p>

  <h2>Delivery details</h2>
  <form method="post" action="<?= e(url('pages/checkout.php')) ?>">
    <?= csrf_field() ?>

    <p>
      <label for="customer_name">Your name</label><br>
      <input type="text" id="customer_name" name="customer_name" maxlength="100" value="<?= e($values['customer_name']) ?>" required>
      <?php if (isset($errors['customer_name'])): ?><br><span role="alert"><?= e($errors['customer_name']) ?></span><?php endif; ?>
    </p>

    <p>
      <label for="phone">Phone</label><br>
      <input type="text" id="phone" name="phone" maxlength="30" value="<?= e($values['phone']) ?>" placeholder="+996 555 123 456" required>
      <?php if (isset($errors['phone'])): ?><br><span role="alert"><?= e($errors['phone']) ?></span><?php endif; ?>
    </p>

    <p>
      <label for="address">Delivery address</label><br>
      <input type="text" id="address" name="address" maxlength="255" value="<?= e($values['address']) ?>" placeholder="Street, house, apartment" required>
      <?php if (isset($errors['address'])): ?><br><span role="alert"><?= e($errors['address']) ?></span><?php endif; ?>
    </p>

    <p>
      <label for="delivery_date">Delivery date (within 30 days)</label><br>
      <input type="date" id="delivery_date" name="delivery_date" value="<?= e($values['delivery_date']) ?>" required>
      <?php if (isset($errors['delivery_date'])): ?><br><span role="alert"><?= e($errors['delivery_date']) ?></span><?php endif; ?>
    </p>

    <p>
      <label for="note">Note (optional)</label><br>
      <textarea id="note" name="note" rows="3" maxlength="500"><?= e($values['note']) ?></textarea>
      <?php if (isset($errors['note'])): ?><br><span role="alert"><?= e($errors['note']) ?></span><?php endif; ?>
    </p>

    <div class="actions">
      <a href="<?= e(url('pages/cart.php')) ?>" class="btn">← Back to cart</a>
      <button type="submit" class="btn btn-primary btn-large">Place order</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

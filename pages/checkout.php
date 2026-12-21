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

// Returning customers: fill in the phone and address from their last order
// (they can change them).
$lastOrder = db()->prepare(
    'SELECT phone, address FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 1'
);
$lastOrder->execute([(int) $user['id']]);
if ($previous = $lastOrder->fetch()) {
    $values['phone']   = (string) $previous['phone'];
    $values['address'] = (string) $previous['address'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($values as $key => $default) {
        $values[$key] = post_str($key);
    }

    if (!validate_length($values['customer_name'], 2, 80)) {
        $errors['customer_name'] = 'Please enter your name (2 to 80 characters).';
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
        } catch (PDOException $ex) {
            // Database details go to the error log, never to the customer.
            error_log((string) $ex);
            $errors['form'] = 'Sorry, something went wrong. Your order was not placed. Please try again.';
        } catch (RuntimeException $ex) {
            $errors['form'] = $ex->getMessage();
        }
    }
}

$page_title = 'Checkout';
$extra_css  = 'builder.css?v=2';

// The calendar only offers dates the server accepts (today to 30 days ahead).
$minDate = (new DateTime('today'))->format('Y-m-d');
$maxDate = (new DateTime('today'))->modify('+30 days')->format('Y-m-d');

/** Red error under a field, linked to it for screen readers. */
function checkout_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<span class="field-error" id="' . e($field) . '-error" role="alert">' . e($errors[$field]) . '</span>';
}

/** aria attributes for a field that has an error. */
function checkout_aria(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . e($field) . '-error"' : '';
}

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

  <div class="checkout-layout">

    <!-- Left: delivery details -->
    <form method="post" action="<?= e(url('pages/checkout.php')) ?>" class="checkout-form" id="checkout-form">
      <?= csrf_field() ?>

      <h2>Delivery details</h2>

      <div class="form-row">
        <label for="customer_name">Your name</label>
        <input type="text" id="customer_name" name="customer_name" maxlength="80" autocomplete="name"
               value="<?= e($values['customer_name']) ?>" required<?= checkout_aria($errors, 'customer_name') ?>>
        <?= checkout_error($errors, 'customer_name') ?>
      </div>

      <div class="form-row">
        <label for="phone">Phone</label>
        <input type="tel" id="phone" name="phone" maxlength="30" autocomplete="tel"
               value="<?= e($values['phone']) ?>" placeholder="+996 555 123 456" required<?= checkout_aria($errors, 'phone') ?>>
        <?= checkout_error($errors, 'phone') ?>
      </div>

      <div class="form-row">
        <label for="address">Delivery address</label>
        <input type="text" id="address" name="address" maxlength="255" autocomplete="street-address"
               value="<?= e($values['address']) ?>" placeholder="Street, house, apartment" required<?= checkout_aria($errors, 'address') ?>>
        <?= checkout_error($errors, 'address') ?>
      </div>

      <div class="form-row">
        <label for="delivery_date">Delivery date</label>
        <input type="date" id="delivery_date" name="delivery_date"
               min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>"
               value="<?= e($values['delivery_date']) ?>" required<?= checkout_aria($errors, 'delivery_date') ?>>
        <small class="field-hint">From today up to 30 days ahead.</small>
        <?= checkout_error($errors, 'delivery_date') ?>
      </div>

      <div class="form-row">
        <label for="note">Note <span class="field-optional">(optional)</span></label>
        <textarea id="note" name="note" rows="3" maxlength="500"
                  placeholder="For example: a card with a message, or call before delivery"<?= checkout_aria($errors, 'note') ?>><?= e($values['note']) ?></textarea>
        <?= checkout_error($errors, 'note') ?>
      </div>
    </form>

    <!-- Right: what is being ordered and the button to place it -->
    <aside class="checkout-summary" aria-label="Your order">
      <h2>Your order</h2>

      <ul class="checkout-lines">
        <?php foreach ($lines as $line): ?>
          <li>
            <span><?= (int) $line['qty'] ?> × <?= e($line['name']) ?></span>
            <span><?= e(format_price($line['subtotal'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>

      <p class="cart-total checkout-total">
        <span>Total</span>
        <strong><?= e(format_price($total)) ?></strong>
      </p>

      <p><span class="payment-note">Payment: cash on delivery</span></p>

      <button type="submit" form="checkout-form" class="btn btn-primary btn-large checkout-submit">Place order</button>
      <a href="<?= e(url('pages/cart.php')) ?>" class="checkout-back">← Back to cart</a>
    </aside>

  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

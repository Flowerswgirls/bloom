<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = ['products' => [], 'custom' => []];
}
$_SESSION['cart']['products'] = $_SESSION['cart']['products'] ?? [];
$_SESSION['cart']['custom']   = $_SESSION['cart']['custom'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = post_str('action');
    $type   = post_str('type');
    $id     = validate_int($_POST['id'] ?? null, 1);
    $qty    = validate_int($_POST['qty'] ?? 1, 1, 50);

    if ($action === 'clear') {
        $_SESSION['cart'] = ['products' => [], 'custom' => []];
        set_flash('info', 'Your cart is empty.');
    } elseif ($id === null || !in_array($type, ['product', 'custom'], true)) {
        set_flash('error', 'That item could not be found.');
    } elseif ($action === 'remove') {
        $bucket = ($type === 'custom') ? 'custom' : 'products';
        unset($_SESSION['cart'][$bucket][$id]);
        set_flash('info', 'Item removed.');
    } elseif (($action === 'add' || $action === 'update') && $qty === null) {
        set_flash('error', 'Please enter a quantity between 1 and 50.');
    } elseif ($type === 'custom') {
        if ($action === 'update' && isset($_SESSION['cart']['custom'][$id])) {
            $_SESSION['cart']['custom'][$id] = $qty;
            set_flash('success', 'Cart updated.');
            $addedId = $id;
        } else {
            set_flash('error', 'Custom bouquets are added from the builder.');
        }
    } elseif ($action === 'add' || $action === 'update') {
        $stmt = db()->prepare('SELECT id, stock FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product || (int) $product['stock'] < 1) {
            set_flash('error', 'Sorry, this bouquet is not available.');
        } else {
            $current = $_SESSION['cart']['products'][$id] ?? 0;
            $newQty  = ($action === 'add') ? $current + $qty : $qty;
            $newQty  = min($newQty, 50, (int) $product['stock']);
            $_SESSION['cart']['products'][$id] = $newQty;
            set_flash('success', 'Cart updated.');
        }
    } else {
        set_flash('error', 'Unknown action.');
    }

    redirect('pages/cart.php');
}

/* Items for display: names and prices always come from the database. */
$items = cart_lines();
$total = cart_total($items);

// Forget ids that no longer exist in the database.
$seen = ['product' => [], 'custom' => []];
foreach ($items as $line) {
    $seen[$line['type']][$line['id']] = true;
}
foreach (array_keys($_SESSION['cart']['products']) as $pid) {
    if (!isset($seen['product'][$pid])) {
        unset($_SESSION['cart']['products'][$pid]);
    }
}
foreach (array_keys($_SESSION['cart']['custom']) as $cid) {
    if (!isset($seen['custom'][$cid])) {
        unset($_SESSION['cart']['custom'][$cid]);
    }
}

$page_title = 'Your cart';
$extra_css  = 'builder.css?v=2';
require __DIR__ . '/../includes/header.php';
?>
<section class="container cart">
  <ol class="steps" aria-label="Order steps">
    <li class="steps-item is-current">1. Cart</li>
    <li class="steps-item">2. Checkout</li>
    <li class="steps-item">3. Confirmation</li>
  </ol>

  <h1>Your cart</h1>

  <?php if (!$items): ?>
    <p>Your cart is empty.</p>
    <p><a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">Browse the catalog</a></p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="cart-table">
        <thead>
          <tr>
            <th>Item</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
            <th><span class="visually-hidden">Remove</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <?php $rowId = $item['type'] . '-' . (int) $item['id']; ?>
            <tr>
              <td>
                <div class="cart-item">
                  <?php if ($item['image'] !== null): ?>
                    <img src="<?= e(url('images/' . $item['image'])) ?>" alt="" class="cart-thumb" loading="lazy">
                  <?php else: ?>
                    <span class="cart-thumb cart-thumb-custom" aria-hidden="true">✿</span>
                  <?php endif; ?>
                  <span>
                    <?= e($item['name']) ?>
                    <?php if ($item['type'] === 'custom'): ?><small>Your custom bouquet</small><?php endif; ?>
                  </span>
                </div>
              </td>
              <td><?= e(format_price($item['price'])) ?></td>
              <td>
                <!-- − and + send the new quantity right away (same buttons as the builder). -->
                <form method="post" action="<?= e(url('pages/cart.php')) ?>" class="qty cart-qty">
                  <?= csrf_field() ?>
                  <input type="hidden" name="type" value="<?= e($item['type']) ?>">
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                  <input type="hidden" name="action" value="update">
                  <button type="submit" name="qty" value="<?= (int) $item['qty'] - 1 ?>"
                          aria-label="One less <?= e($item['name']) ?>" <?= (int) $item['qty'] <= 1 ? 'disabled' : '' ?>>−</button>
                  <span class="cart-qty-value" aria-label="Quantity"><?= (int) $item['qty'] ?></span>
                  <button type="submit" name="qty" value="<?= (int) $item['qty'] + 1 ?>"
                          aria-label="One more <?= e($item['name']) ?>" <?= (int) $item['qty'] >= 50 ? 'disabled' : '' ?>>+</button>
                </form>
              </td>
              <td><?= e(format_price($item['subtotal'])) ?></td>
              <td>
                <form method="post" action="<?= e(url('pages/cart.php')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="type" value="<?= e($item['type']) ?>">
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                  <button type="submit" name="action" value="remove" class="btn btn-small btn-danger">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <p class="cart-total">Total: <strong><?= e(format_price($total)) ?></strong></p>

    <form method="post" action="<?= e(url('pages/cart.php')) ?>"
          onsubmit="return confirm('Remove everything from your cart?');">
      <?= csrf_field() ?>
      <button type="submit" name="action" value="clear" class="btn btn-small btn-danger">Clear cart</button>
    </form>

    <div class="actions">
      <a href="<?= e(url('pages/catalog.php')) ?>" class="btn">← Continue shopping</a>
      <a href="<?= e(url('pages/checkout.php')) ?>" class="btn btn-primary btn-large">Go to checkout →</a>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

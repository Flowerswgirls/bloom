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
    $id     = validate_int($_POST['id'] ?? null, 1);
    $qty    = validate_int($_POST['qty'] ?? 1, 1, 50);

    if ($action === 'clear') {
        $_SESSION['cart'] = ['products' => [], 'custom' => []];
        set_flash('info', 'Your cart is empty.');
    } elseif ($id === null || post_str('type') !== 'product') {
        set_flash('error', 'That item could not be found.');
    } elseif ($action === 'remove') {
        unset($_SESSION['cart']['products'][$id]);
        set_flash('info', 'Item removed.');
    } elseif (($action === 'add' || $action === 'update') && $qty === null) {
        set_flash('error', 'Please enter a quantity between 1 and 50.');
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

/* Read the items for display, with names and prices from the database. */
$items = [];
$total = 0.0;
$ids   = array_map('intval', array_keys($_SESSION['cart']['products']));

if ($ids) {
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt  = db()->prepare("SELECT id, name, price FROM products WHERE id IN ($marks)");
    $stmt->execute($ids);
    $found = [];

    foreach ($stmt->fetchAll() as $row) {
        $pid      = (int) $row['id'];
        $qty      = (int) $_SESSION['cart']['products'][$pid];
        $subtotal = (float) $row['price'] * $qty;
        $total   += $subtotal;
        $found[]  = $pid;
        $items[]  = [
            'id'       => $pid,
            'name'     => $row['name'],
            'price'    => (float) $row['price'],
            'qty'      => $qty,
            'subtotal' => $subtotal,
        ];
    }

    // Forget products that no longer exist in the database.
    foreach ($ids as $pid) {
        if (!in_array($pid, $found, true)) {
            unset($_SESSION['cart']['products'][$pid]);
        }
    }
}

$page_title = 'Cart';
$extra_css  = 'builder.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="container cart">
  <h1>Your cart</h1>

  <?php if (!$items): ?>
    <p>Your cart is empty.</p>
    <p><a href="<?= e(url('pages/catalog.php')) ?>">Browse the catalog</a></p>
  <?php else: ?>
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
          <tr>
            <td><?= e($item['name']) ?></td>
            <td><?= e(format_price($item['price'])) ?></td>
            <td>
              <form method="post" action="<?= e(url('pages/cart.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="product">
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <label for="qty-<?= (int) $item['id'] ?>" class="visually-hidden">Quantity of <?= e($item['name']) ?></label>
                <input type="number" id="qty-<?= (int) $item['id'] ?>" name="qty" min="1" max="50" value="<?= (int) $item['qty'] ?>">
                <button type="submit" name="action" value="update">Update</button>
              </form>
            </td>
            <td><?= e(format_price($item['subtotal'])) ?></td>
            <td>
              <form method="post" action="<?= e(url('pages/cart.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="product">
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <button type="submit" name="action" value="remove">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <p class="cart-total">Total: <strong><?= e(format_price($total)) ?></strong></p>

    <form method="post" action="<?= e(url('pages/cart.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit" name="action" value="clear">Clear cart</button>
    </form>

    <p>
      <a href="<?= e(url('pages/catalog.php')) ?>">Continue shopping</a>
      <a href="<?= e(url('pages/checkout.php')) ?>" class="button">Go to checkout</a>
    </p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

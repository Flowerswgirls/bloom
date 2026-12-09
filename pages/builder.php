<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = ['products' => [], 'custom' => []];
}
$_SESSION['cart']['custom'] = $_SESSION['cart']['custom'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_login();

    $action = post_str('action');
    $name   = post_str('name');
    $stems  = (isset($_POST['stems']) && is_array($_POST['stems'])) ? $_POST['stems'] : [];

    try {
        if ($action !== 'save' && $action !== 'add_to_cart') {
            throw new RuntimeException('Unknown action.');
        }

        $bouquetId = create_custom_bouquet((int) current_user()['id'], $name, $stems);

        if ($action === 'add_to_cart') {
            $_SESSION['cart']['custom'][$bouquetId] = 1;
            set_flash('success', 'Your bouquet was added to the cart.');
            redirect('pages/cart.php');
        }

        set_flash('success', 'Your bouquet was saved.');
        redirect('pages/builder.php');
    } catch (RuntimeException $ex) {
        set_flash('error', $ex->getMessage());
        redirect('pages/builder.php');
    }
}

$page_title = 'Bouquet builder';
$extra_css  = 'builder.css';
require __DIR__ . '/../includes/header.php';

$types = [
    'flower'   => 'Flowers',
    'greenery' => 'Greenery',
    'filler'   => 'Fillers',
    'wrap'     => 'Wrap',
];

$stmt = db()->query('SELECT id, name, type, color, palette, price, stock FROM flowers WHERE stock > 0 ORDER BY name');
$grouped = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $grouped[$row['type']][] = $row;
}
?>
<div class="builder">
  <h1>Build your bouquet</h1>
  <p>Choose your stems. The total will update as you go.</p>

  <form method="post" action="builder.php" class="builder-layout">
    <?= csrf_field() ?>

    <section class="builder-stems" aria-label="Choose stems">
      <p>
        <label for="palette">Colour palette</label>
        <select id="palette" name="palette">
          <option value="">All colours</option>
          <option value="warm">Warm</option>
          <option value="pastel">Pastel</option>
          <option value="cool">Cool</option>
        </select>
      </p>

      <?php foreach ($types as $typeKey => $typeLabel): ?>
        <?php if (!empty($grouped[$typeKey])): ?>
          <h2><?= htmlspecialchars($typeLabel) ?></h2>
          <ul class="stem-list">
            <?php foreach ($grouped[$typeKey] as $f): ?>
              <li class="stem" data-palette="<?= htmlspecialchars($f['palette']) ?>">
                <span class="stem-name"><?= htmlspecialchars($f['name']) ?> (<?= htmlspecialchars($f['color']) ?>)</span>
                <span class="stem-price"><?= e(format_price($f['price'])) ?></span>
                <label for="stem-<?= (int)$f['id'] ?>" class="visually-hidden">Quantity of <?= htmlspecialchars($f['name']) ?></label>
                <input type="number"
                       id="stem-<?= (int)$f['id'] ?>"
                       name="stems[<?= (int)$f['id'] ?>]"
                       min="0"
                       max="<?= min(50, (int)$f['stock']) ?>"
                       value="0"
                       data-price="<?= number_format((float)$f['price'], 2, '.', '') ?>">
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      <?php endforeach; ?>
    </section>

    <aside class="builder-summary" aria-label="Your bouquet">
      <h2>Your bouquet</h2>
      <p>
        <label for="bouquet-name">Bouquet name</label>
        <input type="text" id="bouquet-name" name="name" maxlength="100" required>
      </p>
      <p class="builder-total">Total: <strong id="builder-total">0.00 сом</strong></p>
      <button type="submit" name="action" value="save">Save bouquet</button>
      <button type="submit" name="action" value="add_to_cart">Add to cart</button>
    </aside>
  </form>
</div>
<script src="../js/builder.js" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

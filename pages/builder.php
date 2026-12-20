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
    // No name typed: use a friendly default instead of a silent browser error.
    if ($name === '') {
        $name = 'My bouquet';
    }
    $stems  = (isset($_POST['stems']) && is_array($_POST['stems'])) ? $_POST['stems'] : [];

    try {
        if ($action !== 'save' && $action !== 'add_to_cart') {
            throw new RuntimeException('Unknown action.');
        }

        $bouquetId = create_custom_bouquet((int) current_user()['id'], $name, $stems);

        if ($action === 'add_to_cart') {
            // The same bouquet again adds one more (at most 50).
            $_SESSION['cart']['custom'][$bouquetId] = min(50, (int) ($_SESSION['cart']['custom'][$bouquetId] ?? 0) + 1);
            set_flash('success', 'Your bouquet was added to the cart.');
            redirect('pages/cart.php');
        }

        set_flash('success', 'Your bouquet "' . $name . '" was saved. Find it in My account → Saved bouquets.');
        redirect('pages/builder.php');
    } catch (RuntimeException $ex) {
        set_flash('error', $ex->getMessage());
        redirect('pages/builder.php');
    }
}

$page_title = 'Build a bouquet — Fialka';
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

// Colour names from the database mapped to colours for the small dots.
// Only these fixed values ever reach the style attribute.
$colourDots = [
    'red' => '#d62839', 'pink' => '#f28cb1', 'white' => '#ffffff', 'yellow' => '#f6d02f',
    'orange' => '#f28c28', 'purple' => '#8e44ad', 'blue' => '#4a7bd0', 'green' => '#4f9d5a',
    'brown' => '#8b5a2b', 'beige' => '#e8d8bf', 'clear' => '#eef3f6', 'black' => '#222222',
];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $grouped[$row['type']][] = $row;
}
?>
<section class="container builder">
  <h1>Build your bouquet</h1>
  <p>Choose your stems with the + and − buttons. The total updates as you go.</p>

  <form method="post" action="<?= e(url('pages/builder.php')) ?>" class="builder-layout">
    <?= csrf_field() ?>

    <div class="builder-stems">
      <nav class="type-tabs" aria-label="Stem groups">
        <?php foreach ($types as $typeKey => $typeLabel): ?>
          <?php if (!empty($grouped[$typeKey])): ?>
            <a href="#group-<?= e($typeKey) ?>"><?= e($typeLabel) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>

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
          <h2 id="group-<?= e($typeKey) ?>"><?= e($typeLabel) ?></h2>
          <ul class="stem-list">
            <?php foreach ($grouped[$typeKey] as $f): ?>
              <li class="stem" data-palette="<?= e($f['palette']) ?>">
                <span class="stem-name">
                  <span class="stem-dot" style="background: <?= $colourDots[$f['color']] ?? '#cccccc' ?>" title="<?= e($f['color']) ?>"></span>
                  <?= e($f['name']) ?>
                  <span class="visually-hidden">(<?= e($f['color']) ?>)</span>
                </span>
                <span class="stem-price"><?= e(format_price($f['price'])) ?></span>
                <label for="stem-<?= (int) $f['id'] ?>" class="visually-hidden">Quantity of <?= e($f['name']) ?></label>
                <input type="number"
                       id="stem-<?= (int) $f['id'] ?>"
                       name="stems[<?= (int) $f['id'] ?>]"
                       min="0"
                       max="<?= min(50, (int) $f['stock']) ?>"
                       value="0"
                       data-price="<?= number_format((float) $f['price'], 2, '.', '') ?>"
                       data-name="<?= e($f['name']) ?>">
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <aside class="builder-summary" aria-label="Your bouquet">
      <h2>Your bouquet</h2>
      <p>
        <label for="bouquet-name">Bouquet name</label>
        <input type="text" id="bouquet-name" name="name" maxlength="100" placeholder="My bouquet">
      </p>
      <p class="builder-count"><span id="builder-count">0</span> stems selected</p>
      <!-- Filled by builder.js: the chosen stems, each with a remove button. -->
      <ul class="builder-picked" id="builder-picked" aria-live="polite"></ul>
      <p class="builder-total">Total: <strong id="builder-total">0.00 сом</strong></p>
      <?php if (!is_logged_in()): ?>
        <p class="builder-note">Please <a href="<?= e(url('pages/login.php?next=pages/builder.php')) ?>">log in</a> to save or order your bouquet.</p>
      <?php endif; ?>
      <div class="actions">
        <button type="submit" name="action" value="add_to_cart" class="btn btn-primary btn-large">Add to cart</button>
        <button type="submit" name="action" value="save" class="btn">Save bouquet</button>
      </div>
      <p class="builder-hint">Bouquets you order or save are kept in <strong>Saved bouquets</strong>, so you can order them again.</p>
    </aside>
  </form>
</section>
<script src="<?= e(url('js/builder.js')) ?>" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

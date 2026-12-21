<?php
/**
 * Admin: stems for the bouquet builder (flowers, greenery, fillers, wrap).
 * Owner: Aruuke (M4).
 *
 * Custom bouquets take stems out of flowers.stock at checkout. Here the
 * admin adds a delivery (+50) or removes damaged stems (-5).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

require_admin();

$pdo = db();

const STEMS_LOW = 20;      // this many or fewer = "Low stock" (same on the dashboard)
const STEMS_MAX = 10000;   // the most the shop can have of one stem

$typeLabels = [
    'flower'   => 'Flowers',
    'greenery' => 'Greenery',
    'filler'   => 'Fillers',
    'wrap'     => 'Wrap',
];

// Optional filter: ?stock=low or ?stock=out. The forms send it too, so the
// admin returns to the same view after a change.
$stockFilter = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('stock') : get_str('stock');
if (!in_array($stockFilter, ['low', 'out'], true)) {
    $stockFilter = '';
}

// --------------------------------------------------
// Change the stock of one stem (POST + CSRF)
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $returnPath = 'admin/stems.php' . ($stockFilter !== '' ? '?stock=' . $stockFilter : '');
    $flowerId   = validate_int(post_str('flower_id'), 1);
    $change     = validate_int(post_str('change'), -STEMS_MAX, STEMS_MAX);

    if ($flowerId === null || $change === null || $change === 0) {
        set_flash('error', 'Enter a whole number, for example 50 to add stems or -5 to remove them.');
        redirect($returnPath);
    }

    // Add to the current stock in one query instead of saving a new total:
    // an order placed at the same moment is not overwritten. The WHERE part
    // keeps the stock between 0 and STEMS_MAX.
    $update = $pdo->prepare(
        'UPDATE flowers
         SET stock = CAST(stock AS SIGNED) + ?
         WHERE id = ? AND CAST(stock AS SIGNED) + ? BETWEEN 0 AND ?'
    );
    $update->execute([$change, $flowerId, $change, STEMS_MAX]);

    $find = $pdo->prepare('SELECT name, stock FROM flowers WHERE id = ?');
    $find->execute([$flowerId]);
    $flower = $find->fetch();

    if (!$flower) {
        set_flash('error', 'Stem not found.');
    } elseif ($update->rowCount() === 0) {
        set_flash('error', $flower['name'] . ' has ' . (int) $flower['stock']
            . ' in stock. The new stock must be between 0 and ' . STEMS_MAX . '.');
    } else {
        set_flash('success', $flower['name'] . ': ' . ($change > 0 ? 'added ' : 'removed ')
            . abs($change) . ', now ' . (int) $flower['stock'] . ' in stock.');
    }

    redirect($returnPath);
}

// --------------------------------------------------
// Load the stems, grouped by type
// --------------------------------------------------

$stems = $pdo->query(
    'SELECT id, name, type, color, price, stock FROM flowers ORDER BY type, name'
)->fetchAll();

$lowCount = 0;
$outCount = 0;
$grouped  = [];

foreach ($stems as $stem) {
    $stock = (int) $stem['stock'];
    $isOut = $stock === 0;
    $isLow = !$isOut && $stock <= STEMS_LOW;

    $outCount += $isOut ? 1 : 0;
    $lowCount += $isLow ? 1 : 0;

    if (($stockFilter === 'low' && !$isLow) || ($stockFilter === 'out' && !$isOut)) {
        continue;
    }
    $grouped[$stem['type']][] = $stem;
}

$page_title = 'Admin: Stems';
$extra_css = 'admin.css';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Stems</h1>
        <p>Single stems for the bouquet builder. Type 50 to add a delivery, or -5 to remove damaged stems.</p>
    </div>
</div>

<div class="admin-stats admin-stats-filter">

    <a class="admin-stat <?= $stockFilter === '' ? 'is-selected' : '' ?>" href="<?= e(url('admin/stems.php')) ?>">
        <span class="admin-stat-value"><?= count($stems) ?></span>
        <span class="admin-stat-label">All stems</span>
    </a>

    <a class="admin-stat <?= $lowCount > 0 ? 'is-attention' : '' ?> <?= $stockFilter === 'low' ? 'is-selected' : '' ?>"
       href="<?= e(url('admin/stems.php?stock=low')) ?>">
        <span class="admin-stat-value"><?= $lowCount ?></span>
        <span class="admin-stat-label">Low stock (<?= STEMS_LOW ?> or less)</span>
    </a>

    <a class="admin-stat <?= $outCount > 0 ? 'is-attention' : '' ?> <?= $stockFilter === 'out' ? 'is-selected' : '' ?>"
       href="<?= e(url('admin/stems.php?stock=out')) ?>">
        <span class="admin-stat-value"><?= $outCount ?></span>
        <span class="admin-stat-label">Out of stock</span>
    </a>

</div>

<?php if (empty($grouped)): ?>

    <p class="empty-note">
        No stems here. <a href="<?= e(url('admin/stems.php')) ?>">Show all stems</a>
    </p>

<?php endif; ?>

<?php foreach ($typeLabels as $type => $label): ?>
    <?php if (empty($grouped[$type])) { continue; } ?>

    <h2><?= e($label) ?></h2>

    <div class="admin-table-wrap">
        <table class="admin-table admin-stems">
            <thead>
                <tr>
                    <th scope="col">Stem</th>
                    <th scope="col">Price</th>
                    <th scope="col">Stock</th>
                    <th scope="col">Add or remove</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grouped[$type] as $stem): ?>
                    <?php
                    $stemId     = (int) $stem['id'];
                    $stock      = (int) $stem['stock'];
                    $stockClass = $stock === 0 ? 'is-out' : ($stock <= STEMS_LOW ? 'is-low' : 'is-ok');
                    $stockText  = $stock === 0 ? 'Out of stock' : $stock . ' · ' . ($stock <= STEMS_LOW ? 'Low stock' : 'In stock');
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($stem['name']) ?></strong>
                            <span class="admin-product-meta"><?= e($stem['color']) ?></span>
                        </td>
                        <td class="admin-nowrap"><?= e(format_price((float) $stem['price'])) ?></td>
                        <td><span class="admin-stock <?= $stockClass ?>"><?= e($stockText) ?></span></td>
                        <td>
                            <form method="post" action="<?= e(url('admin/stems.php')) ?>" class="admin-stem-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="flower_id" value="<?= $stemId ?>">
                                <input type="hidden" name="stock" value="<?= e($stockFilter) ?>">
                                <label class="visually-hidden" for="change-<?= $stemId ?>">Stems of <?= e($stem['name']) ?> to add or remove</label>
                                <input type="number" id="change-<?= $stemId ?>" name="change" step="1"
                                       min="<?= -$stock ?>" max="<?= STEMS_MAX - $stock ?>" placeholder="+50" required>
                                <button type="submit" class="btn btn-secondary btn-small">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endforeach; ?>

<?php
require __DIR__ . '/_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';

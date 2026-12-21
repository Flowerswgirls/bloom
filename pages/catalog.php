<?php
require_once __DIR__ . '/../includes/auth.php';

$q        = get_str('q');
$category = validate_int($_GET['category'] ?? null, 1); // null = all
$sort     = get_str('sort');

// ORDER BY strict whitelist
$orders = [
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC',
    'newest'     => 'p.created_at DESC, p.id DESC',
];
$orderBy = $orders[$sort] ?? $orders['newest'];

$where  = [];
$params = [];

if ($q !== '') {
    // Escape LIKE wildcards so that a search for "%" or "_" matches the literal character
    $like     = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}

if ($category !== null) {
    $where[]  = 'p.category_id = ?';
    $params[] = $category;
}

$sql = 'SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category
        FROM products p
        JOIN categories c ON c.id = p.category_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY $orderBy";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$page_title = 'Catalog';
require __DIR__ . '/../includes/header.php';
?>

<section class="catalog-header">
    <h1>Bouquet Catalog</h1>
    <p class="results-count">
        <?= e((string) count($products)) ?> <?= count($products) === 1 ? 'bouquet' : 'bouquets' ?> found
    </p>
</section>

<form method="get" action="<?= e(url('pages/catalog.php')) ?>" class="filter-bar">
    <div class="filter-group filter-group--search">
        <label for="q">Search</label>
        <input
            type="text"
            id="q"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Search by flower or description..."
        >
    </div>

    <div class="filter-group">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option
                    value="<?= e((string) $cat['id']) ?>"
                    <?= $category === (int) $cat['id'] ? 'selected' : '' ?>
                >
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="filter-group">
        <label for="sort">Sort by</label>
        <select id="sort" name="sort">
            <option value="newest" <?= ($sort === '' || $sort === 'newest') ? 'selected' : '' ?>>Newest</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name (A–Z)</option>
        </select>
    </div>

    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        <?php if ($q !== '' || $category !== null || ($sort !== '' && $sort !== 'newest')): ?>
            <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($products)): ?>
    <div class="empty-state">
        <h2>No bouquets match your search</h2>
        <p>Try a different keyword or reset your filters to view all available arrangements.</p>
        <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">Clear filters</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $p): ?>
            <article class="product-card">
                <a href="<?= e(url('pages/product.php?id=' . (int) $p['id'])) ?>" class="product-card__media">
                    <img
                        src="<?= e(url('images/' . $p['image'])) ?>"
                        alt="<?= e($p['name']) ?>"
                        class="product-card__img"
                    >
                    <?php if ((int) $p['stock'] === 0): ?>
                        <span class="badge badge--out-of-stock">Out of stock</span>
                    <?php endif; ?>
                </a>

                <div class="product-card__body">
                    <span class="product-card__category"><?= e($p['category']) ?></span>
                    <h2 class="product-card__title">
                        <a href="<?= e(url('pages/product.php?id=' . (int) $p['id'])) ?>">
                            <?= e($p['name']) ?>
                        </a>
                    </h2>
                    <p class="product-card__price">
                        <?= e(number_format((float) $p['price'], 0)) ?> сом
                    </p>
                    <?php
$pid    = (int) $p['id'];
$inCart = (int) ($_SESSION['cart']['products'][$pid] ?? 0);
$full   = $inCart >= min((int) $p['stock'], 50);
$back   = http_build_query(array_diff_key($_GET, ['added' => 1]));
?>
<div class="card-cart" id="p<?= $pid ?>">
    <p><?= (int) $p['stock'] ?> available<?= $inCart ? " · $inCart in cart" : '' ?></p>
    <form method="post" action="<?= e(url('pages/cart.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="type" value="product">
        <input type="hidden" name="id" value="<?= $pid ?>">
        <input type="hidden" name="qty" value="1">
        <input type="hidden" name="from" value="catalog">
        <input type="hidden" name="back" value="<?= e($back) ?>">
        <?php $added = (int) ($_GET['added'] ?? 0) === $pid; ?>
        <button type="submit" class="<?= $added ? 'added' : '' ?>" <?= $full ? 'disabled' : '' ?>>
            <?= $added ? '✓ Added' : ((int) $p['stock'] === 0 ? 'Out of stock' : ($full ? 'All in cart' : 'Add to cart')) ?>
        </button>
    </form>
</div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
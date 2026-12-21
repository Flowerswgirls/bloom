
<?php
// Protect this page: only administrators can manage products.
require_once __DIR__ . '/../includes/auth.php';

require_admin();

// Get the shared database connection.
$pdo = db();

// --------------------------------------------------
// 1. HANDLE PRODUCT DELETION
// --------------------------------------------------

// Products must be deleted through POST, not a normal link.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product_id'])) {
    // Verify that the request came from our application.
    verify_csrf();

    // Validate the submitted product ID.
    $productId = filter_var(
        $_POST['delete_product_id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$productId) {
        set_flash('error', 'Invalid product ID.');
        redirect('admin/products.php');
    }

    try {
        // Remember the photo, so an uploaded one can be removed too.
        $imageStmt = $pdo->prepare('SELECT image FROM products WHERE id = ?');
        $imageStmt->execute([$productId]);
        $image = (string) $imageStmt->fetchColumn();

        // The prepared statement prevents SQL injection.
        $delete = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $delete->execute([$productId]);

        if ($delete->rowCount() > 0) {
            // Only photos uploaded through the admin (images/uploads/) are
            // deleted; the shop's own photos stay.
            if (str_starts_with($image, 'uploads/') && is_file(__DIR__ . '/../images/' . $image)) {
                unlink(__DIR__ . '/../images/' . $image);
            }

            set_flash('success', 'Product deleted successfully.');
        } else {
            set_flash('error', 'Product not found.');
        }
    } catch (PDOException $exception) {
        // Do not expose database errors to visitors.
        set_flash('error', 'Could not delete this product.');
    }

    // Redirect to prevent the browser from resubmitting the form.
    redirect('admin/products.php');
}

// --------------------------------------------------
// 2. GET CATEGORIES FOR THE FILTER
// --------------------------------------------------

$categoryQuery = $pdo->query(
    'SELECT id, name FROM categories ORDER BY name ASC'
);

$categories = $categoryQuery->fetchAll();

// --------------------------------------------------
// 3. READ SEARCH AND FILTER VALUES
// --------------------------------------------------

$search = trim(get_str('search'));
$categoryId = filter_var(
    get_str('category'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Only allow these three stock filter values.
$stockFilter = get_str('stock');

if (!in_array($stockFilter, ['in_stock', 'low_stock', 'out_of_stock'], true)) {
    $stockFilter = '';
}

// --------------------------------------------------
// 4. BUILD THE PRODUCT QUERY
// --------------------------------------------------

// Start with the basic query joining products to categories.
$sql = '
    SELECT
        p.id,
        p.name,
        p.price,
        p.stock,
        p.image,
        p.is_featured,
        c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
';

$conditions = [];
$params = [];

// Search by product name.
if ($search !== '') {
    $conditions[] = 'p.name LIKE ?';
    $params[] = '%' . $search . '%';
}

// Filter by category.
if ($categoryId !== false && $categoryId !== null) {
    $conditions[] = 'p.category_id = ?';
    $params[] = $categoryId;
}

// Filter by stock availability.
if ($stockFilter === 'in_stock') {
    $conditions[] = 'p.stock > 5';
} elseif ($stockFilter === 'low_stock') {
    $conditions[] = 'p.stock BETWEEN 1 AND 5';
} elseif ($stockFilter === 'out_of_stock') {
    $conditions[] = 'p.stock = 0';
}

// Add the conditions only when filters are selected.
if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY p.created_at DESC';

// Execute the query using prepared statements.
$productQuery = $pdo->prepare($sql);
$productQuery->execute($params);

$products = $productQuery->fetchAll();

// --------------------------------------------------
// 5. GET PRODUCT SUMMARY STATISTICS
// --------------------------------------------------

// These statistics describe all products, not just filtered results.
$statsQuery = $pdo->query('
    SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(stock > 5), 0) AS available_products,
        COALESCE(SUM(stock BETWEEN 1 AND 5), 0) AS low_stock_products,
        COALESCE(SUM(stock = 0), 0) AS out_of_stock_products
    FROM products
');

$stats = $statsQuery->fetch();

// --------------------------------------------------
// 6. HELPER FOR DISPLAYING STOCK STATUS
// --------------------------------------------------

function getStockStatus(int $stock): string
{
    if ($stock === 0) {
        return 'Out of stock';
    }

    if ($stock <= 5) {
        return 'Low stock';
    }

    return 'In stock';
}

// --------------------------------------------------
// 7. LOAD THE SHARED BLOOM HEADER
// --------------------------------------------------
// format_price() gives the shop's price format ("45.00 сом").
require_once __DIR__ . '/../includes/orders.php';

$page_title = 'Admin: Manage Products';

$extra_css = 'admin.css';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';

$hasFilters = $search !== '' || (string) $categoryId !== '' || $stockFilter !== '';
?>

<!-- Page heading with the main action on the right. -->
<div class="admin-page-head">
    <div>
        <h1>Products</h1>
        <p>View, search, and manage the bouquets in the Fialka shop.</p>
    </div>

    <a class="btn btn-primary" href="<?= e(url('admin/product_form.php')) ?>">+ Add product</a>
</div>

<!-- Product summary: same cards as the dashboard; each one filters the list. -->
<div class="admin-stats">

    <a class="admin-stat <?= !$hasFilters ? 'is-selected' : '' ?>" href="<?= e(url('admin/products.php')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['total_products'] ?></span>
        <span class="admin-stat-label">Total products</span>
    </a>

    <a class="admin-stat <?= $stockFilter === 'in_stock' ? 'is-selected' : '' ?>"
       href="<?= e(url('admin/products.php?stock=in_stock')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['available_products'] ?></span>
        <span class="admin-stat-label">In stock</span>
    </a>

    <a class="admin-stat <?= (int) $stats['low_stock_products'] > 0 ? 'is-attention' : '' ?> <?= $stockFilter === 'low_stock' ? 'is-selected' : '' ?>"
       href="<?= e(url('admin/products.php?stock=low_stock')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['low_stock_products'] ?></span>
        <span class="admin-stat-label">Low stock (5 or less)</span>
    </a>

    <a class="admin-stat <?= (int) $stats['out_of_stock_products'] > 0 ? 'is-attention' : '' ?> <?= $stockFilter === 'out_of_stock' ? 'is-selected' : '' ?>"
       href="<?= e(url('admin/products.php?stock=out_of_stock')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['out_of_stock_products'] ?></span>
        <span class="admin-stat-label">Out of stock</span>
    </a>

</div>

<!-- Search and filter form: one row on a computer, stacked on a phone. -->
<form class="admin-filter" method="GET" action="<?= e(url('admin/products.php')) ?>">

    <div class="form-row">
        <label for="search">Search</label>
        <input type="text" id="search" name="search" value="<?= e($search) ?>"
               placeholder="Product name...">
    </div>

    <div class="form-row">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>"
                    <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-row">
        <label for="stock">Stock</label>
        <select id="stock" name="stock">
            <option value="">All stock</option>
            <option value="in_stock" <?= $stockFilter === 'in_stock' ? 'selected' : '' ?>>In stock</option>
            <option value="low_stock" <?= $stockFilter === 'low_stock' ? 'selected' : '' ?>>Low stock (5 or less)</option>
            <option value="out_of_stock" <?= $stockFilter === 'out_of_stock' ? 'selected' : '' ?>>Out of stock</option>
        </select>
    </div>

    <div class="admin-filter-actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        <?php if ($hasFilters): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/products.php')) ?>">Clear</a>
        <?php endif; ?>
    </div>

</form>

<!-- Product table -->
<?php if (empty($products)): ?>

    <p class="empty-note">
        No products match these filters.
        <a href="<?= e(url('admin/products.php')) ?>">Show all products</a>
    </p>

<?php else: ?>

    <div class="admin-table-wrap">
        <table class="admin-table admin-products">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($products as $product): ?>
                    <?php
                    // Convert database values to the expected types.
                    $productId = (int) $product['id'];
                    $stock = (int) $product['stock'];
                    $stockClass = $stock === 0 ? 'is-out' : ($stock <= 5 ? 'is-low' : 'is-ok');
                    ?>
                    <tr>
                        <td>
                            <div class="admin-product">
                                <img src="<?= e(url('images/' . ($product['image'] ?: 'placeholder.jpg'))) ?>"
                                     alt="" class="admin-product-img" loading="lazy">
                                <div>
                                    <strong><?= e($product['name']) ?></strong>
                                    <span class="admin-product-meta">
                                        #<?= $productId ?>
                                        <?php if ((int) $product['is_featured'] === 1): ?>
                                            · <span class="admin-featured">★ Featured</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        </td>

                        <td><?= e($product['category_name']) ?></td>

                        <td class="admin-nowrap"><?= e(format_price((float) $product['price'])) ?></td>

                        <td>
                            <span class="admin-stock <?= $stockClass ?>">
                                <?= $stock === 0 ? 'Out of stock' : $stock . ' · ' . e(getStockStatus($stock)) ?>
                            </span>
                        </td>

                        <td>
                            <div class="admin-row-actions">
                                <!-- Edit this product. -->
                                <a class="btn btn-secondary btn-small"
                                   href="<?= e(url('admin/product_form.php?id=' . $productId)) ?>">Edit</a>

                                <!-- Delete this product using a protected POST form. -->
                                <form method="POST" action="<?= e(url('admin/products.php')) ?>"
                                      onsubmit="return confirm('Delete this product? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_product_id" value="<?= $productId ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php
// Load the shared footer to close the page layout.
require __DIR__ . '/_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';
?>

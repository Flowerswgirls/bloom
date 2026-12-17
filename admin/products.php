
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
        // The prepared statement prevents SQL injection.
        $delete = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $delete->execute([$productId]);

        if ($delete->rowCount() > 0) {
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
        COALESCE(SUM(stock > 0), 0) AS available_products,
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

$page_title = 'Manage Products — Fialka Admin';

$extra_css = 'admin.css';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<!-- Page heading -->
<section>
    <h1>Manage Products</h1>
    <p>View, search, and manage the products in the Fialka shop.</p>
</section>

<!-- Product summary: same cards as the dashboard; each one filters the list. -->
<div class="admin-stats">

    <a class="admin-stat" href="<?= e(url('admin/products.php')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['total_products'] ?></span>
        <span class="admin-stat-label">Total products</span>
    </a>

    <a class="admin-stat" href="<?= e(url('admin/products.php?stock=in_stock')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['available_products'] ?></span>
        <span class="admin-stat-label">Available</span>
    </a>

    <a class="admin-stat <?= (int) $stats['out_of_stock_products'] > 0 ? 'is-attention' : '' ?>"
       href="<?= e(url('admin/products.php?stock=out_of_stock')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['out_of_stock_products'] ?></span>
        <span class="admin-stat-label">Out of stock</span>
    </a>

</div>

<!-- Add product button -->
<section>
    <p>
        <a class="btn btn-primary"
           href="<?= e(url('admin/product_form.php')) ?>">
            + Add New Product
        </a>
    </p>
</section>

<!-- Search and filter form -->
<section class="card">
    <h2>Search and Filter</h2>

    <form method="GET" action="<?= e(url('admin/products.php')) ?>">

        <div class="form-row">
            <label for="search">Product Name</label>

            <input
                type="text"
                id="search"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search products..."
            >
        </div>

        <div class="form-row">
            <label for="category">Category</label>

            <select id="category" name="category">
                <option value="">All Categories</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>
                    >
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <label for="stock">Stock Status</label>

            <select id="stock" name="stock">
                <option value="">All Stock</option>

                <option value="in_stock"
                    <?= $stockFilter === 'in_stock' ? 'selected' : '' ?>>
                    In Stock
                </option>

                <option value="low_stock"
                    <?= $stockFilter === 'low_stock' ? 'selected' : '' ?>>
                    Low Stock
                </option>

                <option value="out_of_stock"
                    <?= $stockFilter === 'out_of_stock' ? 'selected' : '' ?>>
                    Out of Stock
                </option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">
            Apply Filters
        </button>

        <a class="btn" href="<?= e(url('admin/products.php')) ?>">
            Clear Filters
        </a>

    </form>
</section>

<!-- Product table -->
<section>
    <h2>Product List</h2>

    <?php if (empty($products)): ?>

        <div class="card">
            <p>No products found.</p>
        </div>

    <?php else: ?>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($products as $product): ?>

                        <?php
                        // Convert database values to the expected types.
                        $productId = (int) $product['id'];
                        $stock = (int) $product['stock'];
                        ?>

                        <tr>
                            <td><?= $productId ?></td>

                            <td>
                                <?= e($product['name']) ?>

                                <?php if ((int) $product['is_featured'] === 1): ?>
                                    <small>Featured</small>
                                <?php endif; ?>
                            </td>

                            <td><?= e($product['category_name']) ?></td>

                            <td>
                                <?= number_format((float) $product['price'], 2) ?> KGS
                            </td>

                            <td><?= $stock ?></td>

                            <td><?= e(getStockStatus($stock)) ?></td>

                            <td>
                                <!-- Edit this product. -->
                                <a href="<?= e(url('admin/product_form.php?id=' . $productId)) ?>">
                                    Edit
                                </a>

                                <!-- Delete this product using a protected POST form. -->
                                <form
                                    method="POST"
                                    action="<?= e(url('admin/products.php')) ?>"
                                    onsubmit="return confirm('Are you sure you want to delete this product?');"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="delete_product_id"
                                        value="<?= $productId ?>"
                                    >

                                    <button type="submit">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</section>

<?php
// Load the shared footer to close the page layout.
require __DIR__ . '/_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';
?>

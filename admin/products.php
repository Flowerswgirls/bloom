
<?php
// Temporary sample data.
// Later, Member 1's database connection will replace this.

$products = [
    [
        'id' => 1,
        'name' => 'Peony Bouquet',
        'category' => 'Ready-made bouquets',
        'sku' => 'BLM-001',
        'price' => 4500,
        'stock' => 12,
        'visual' => 'peony'
    ],
    [
        'id' => 2,
        'name' => 'Garden Rose Bundle',
        'category' => 'Ready-made bouquets',
        'sku' => 'BLM-002',
        'price' => 3200,
        'stock' => 8,
        'visual' => 'rose'
    ],
    [
        'id' => 3,
        'name' => 'Eucalyptus Stems',
        'category' => 'Greenery',
        'sku' => 'BLM-003',
        'price' => 850,
        'stock' => 24,
        'visual' => 'eucalyptus'
    ],
    [
        'id' => 4,
        'name' => 'Wedding Arch Arrangement',
        'category' => 'Wedding flowers',
        'sku' => 'BLM-004',
        'price' => 12500,
        'stock' => 3,
        'visual' => 'wedding'
    ],
    [
        'id' => 5,
        'name' => 'Dried Lavender Wreath',
        'category' => 'Dried flowers',
        'sku' => 'BLM-005',
        'price' => 2800,
        'stock' => 0,
        'visual' => 'lavender'
    ],
    [
        'id' => 6,
        'name' => 'Tulip Box',
        'category' => 'Ready-made bouquets',
        'sku' => 'BLM-006',
        'price' => 2500,
        'stock' => 15,
        'visual' => 'tulip'
    ],
    [
        'id' => 7,
        'name' => 'Succulent Trio',
        'category' => 'Plants',
        'sku' => 'BLM-007',
        'price' => 1900,
        'stock' => 5,
        'visual' => 'succulent'
    ],
    [
        'id' => 8,
        'name' => 'Sunflower Vase',
        'category' => 'Ready-made bouquets',
        'sku' => 'BLM-008',
        'price' => 3500,
        'stock' => 2,
        'visual' => 'sunflower'
    ]
];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function stockStatus($stock) {
    if ($stock === 0) {
        return ['Out of stock', 'out'];
    }

    if ($stock <= 5) {
        return ['Low stock', 'low'];
    }

    return ['In stock', 'available'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Products | Bloom Administration</title>

    <link rel="stylesheet" href="../css/admin.css">
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a href="products.php" class="brand">bloom<span>.</span></a>

        <p class="sidebar-label">WORKSPACE</p>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="nav-link">
                <span class="nav-icon">⌂</span>
                Dashboard
            </a>

            <a href="products.php" class="nav-link active">
                <span class="nav-icon">◇</span>
                Products
            </a>

            <a href="orders.php" class="nav-link">
                <span class="nav-icon">▤</span>
                Orders
            </a>

            <a href="customers.php" class="nav-link">
                <span class="nav-icon">♧</span>
                Customers
            </a>

            <a href="categories.php" class="nav-link">
                <span class="nav-icon">▦</span>
                Categories
            </a>

            <a href="settings.php" class="nav-link">
                <span class="nav-icon">⚙</span>
                Settings
            </a>

        </nav>

        <div class="sidebar-bottom">
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <strong>Administrator</strong>
                    <small>Store manager</small>
                </div>
            </div>

            <a href="../pages/logout.php" class="logout-link">
                Sign out
            </a>
        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="mobile-header">
            <a href="products.php" class="brand">bloom<span>.</span></a>
            <button class="menu-toggle" id="menuToggle"
                    aria-label="Toggle navigation">☰</button>
        </header>

        <div class="content-wrapper">

            <div class="breadcrumb">
                WORKSPACE <span>/</span> INVENTORY
            </div>

            <!-- PAGE HEADER -->
            <section class="page-header">

                <div>
                    <p class="eyebrow">YOUR COLLECTION</p>

                    <h1>Products<span class="title-period">.</span></h1>

                    <p class="page-description">
                        Every arrangement, stem and detail in one place.
                    </p>
                </div>

                <a href="product_form.php" class="primary-button">
                    <span>+</span> Add product
                </a>

            </section>


            <!-- PRODUCT SUMMARY -->
            <section class="summary-row">

                <div class="summary-item">
                    <span class="summary-label">TOTAL PRODUCTS</span>
                    <strong><?= count($products) ?></strong>
                </div>

                <div class="summary-item">
                    <span class="summary-label">IN STOCK</span>
                    <strong>
                        <?= count(array_filter($products, fn($p) => $p['stock'] > 5)) ?>
                    </strong>
                </div>

                <div class="summary-item">
                    <span class="summary-label">LOW STOCK</span>
                    <strong>
                        <?= count(array_filter($products, fn($p) => $p['stock'] > 0 && $p['stock'] <= 5)) ?>
                    </strong>
                </div>

                <div class="summary-item">
                    <span class="summary-label">OUT OF STOCK</span>
                    <strong>
                        <?= count(array_filter($products, fn($p) => $p['stock'] === 0)) ?>
                    </strong>
                </div>

            </section>


            <!-- PRODUCTS TABLE -->
            <section class="products-section">

                <div class="section-heading">
                    <div>
                        <h2>The collection</h2>
                        <p>A considered selection of everything you offer.</p>
                    </div>

                    <span class="product-count">
                        <?= count($products) ?> pieces
                    </span>
                </div>


                <!-- FILTERS -->
                <div class="filters">

                    <div class="search-box">
                        <span>⌕</span>
                        <input
                            type="search"
                            id="productSearch"
                            placeholder="Search products or SKU..."
                        >
                    </div>

                    <select id="categoryFilter">
                        <option value="">All categories</option>
                        <option value="ready-made bouquets">Ready-made bouquets</option>
                        <option value="greenery">Greenery</option>
                        <option value="wedding flowers">Wedding flowers</option>
                        <option value="dried flowers">Dried flowers</option>
                        <option value="plants">Plants</option>
                    </select>

                    <select id="stockFilter">
                        <option value="">All stock statuses</option>
                        <option value="available">In stock</option>
                        <option value="low">Low stock</option>
                        <option value="out">Out of stock</option>
                    </select>

                </div>


                <!-- TABLE -->
                <div class="table-container">

                    <table class="products-table">

                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>SKU</th>
                                <th>PRICE</th>
                                <th>STOCK</th>
                                <th>STATUS</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>

                        <tbody id="productsTable">

                            <?php foreach ($products as $product): ?>

                                <?php
                                    [$statusLabel, $statusClass] =
                                        stockStatus($product['stock']);
                                ?>

                                <tr
                                    data-name="<?= e(strtolower($product['name'])) ?>"
                                    data-sku="<?= e(strtolower($product['sku'])) ?>"
                                    data-category="<?= e(strtolower($product['category'])) ?>"
                                    data-status="<?= e($statusClass) ?>"
                                >

                                    <td>
                                        <div class="product-info">

                                            <div class="product-thumb <?= e($product['visual']) ?>">
                                                <span></span>
                                            </div>

                                            <div>
                                                <strong><?= e($product['name']) ?></strong>
                                                <small><?= e($product['category']) ?></small>
                                            </div>

                                        </div>
                                    </td>

                                    <td class="sku">
                                        <?= e($product['sku']) ?>
                                    </td>

                                    <td class="price">
                                        <?= number_format($product['price']) ?> сом
                                    </td>

                                    <td class="stock-number">
                                        <?= e($product['stock']) ?> units
                                    </td>

                                    <td>
                                        <span class="status <?= e($statusClass) ?>">
                                            <span class="status-dot"></span>
                                            <?= e($statusLabel) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="actions">
                                            <a href="product_form.php?id=<?= e($product['id']) ?>">
                                                Edit
                                            </a>
                                            <span class="action-divider">/</span>
                                            <span class="delete-label">Delete</span>
                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                    <div id="emptyMessage" class="empty-message" hidden>
                        <h3>No flowers found.</h3>
                        <p>Try changing your search or filters.</p>
                    </div>

                </div>


                <!-- PAGINATION -->
                <div class="table-footer">

                    <p>Showing 1–8 of 8 products</p>

                    <div class="pagination">
                        <button disabled aria-label="Previous page">←</button>
                        <button class="current-page">1</button>
                        <button disabled aria-label="Next page">→</button>
                    </div>

                </div>

            </section>

            <footer class="page-footer">
                <span>Bloom Administration</span>
                <span>Made with care, for flowers.</span>
            </footer>

        </div>

    </main>

</div>


<script>
    const searchInput = document.getElementById('productSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const stockFilter = document.getElementById('stockFilter');
    const rows = document.querySelectorAll('#productsTable tr');
    const emptyMessage = document.getElementById('emptyMessage');

    function filterProducts() {
        const search = searchInput.value.toLowerCase().trim();
        const category = categoryFilter.value;
        const stock = stockFilter.value;

        let visibleCount = 0;

        rows.forEach(row => {
            const matchesSearch =
                row.dataset.name.includes(search) ||
                row.dataset.sku.includes(search);

            const matchesCategory =
                !category || row.dataset.category === category;

            const matchesStock =
                !stock || row.dataset.status === stock;

            const visible =
                matchesSearch && matchesCategory && matchesStock;

            row.hidden = !visible;

            if (visible) visibleCount++;
        });

        emptyMessage.hidden = visibleCount !== 0;
    }

    searchInput.addEventListener('input', filterProducts);
    categoryFilter.addEventListener('change', filterProducts);
    stockFilter.addEventListener('change', filterProducts);

    const menuToggle = document.getElementById('menuToggle');

    menuToggle.addEventListener('click', () => {
        document.querySelector('.sidebar').classList.toggle('open');
    });
</script>

</body>
</html>

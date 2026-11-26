
<?php

// Temporary sample product for testing the edit form.
$sampleProduct = [
    'name' => 'Peony Bouquet',
    'category' => '1',
    'price' => '4500',
    'stock' => '12',
    'description' => 'A beautiful arrangement of fresh pink peonies.'
];

// Check whether we are editing or adding.
$isEditing = isset($_GET['id']);

$product = $isEditing ? $sampleProduct : [
    'name' => '',
    'category' => '',
    'price' => '',
    'stock' => '',
    'description' => ''
];

$errors = [];

// Process submitted form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product['name'] = trim($_POST['name'] ?? '');
    $product['category'] = $_POST['category'] ?? '';
    $product['price'] = $_POST['price'] ?? '';
    $product['stock'] = $_POST['stock'] ?? '';
    $product['description'] = trim($_POST['description'] ?? '');

    // Validate product name.
    if ($product['name'] === '') {
        $errors[] = 'Product name is required.';
    }

    // Validate category.
    if ($product['category'] === '') {
        $errors[] = 'Please select a category.';
    }

    // Validate price.
    if (
        !is_numeric($product['price']) ||
        $product['price'] < 0 ||
        floor((float)$product['price']) != (float)$product['price']
    ) {
        $errors[] = 'Price must be a non-negative whole number.';
    }

    // Validate stock.
    if (
        filter_var($product['stock'], FILTER_VALIDATE_INT) === false ||
        (int)$product['stock'] < 0
    ) {
        $errors[] = 'Stock must be a non-negative whole number.';
    }

    // For now, show validation result.
    // Database INSERT/UPDATE will be added later.

    if (empty($errors)) {
        $success = 'Form validation successful! Database saving is not implemented yet.';
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $isEditing ? 'Edit Product' : 'Add Product' ?> | Bloom</title>

    <link rel="stylesheet" href="../css/admin.css">

</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <a href="products.php" class="brand">
            bloom<span>.</span>
        </a>

        <p class="sidebar-label">WORKSPACE</p>

        <nav class="sidebar-nav">

            <a href="products.php" class="nav-link">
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

        <div class="content-wrapper">

            <div class="breadcrumb">
                WORKSPACE <span>/</span> PRODUCTS
                <span>/</span>
                <?= $isEditing ? 'EDIT' : 'NEW PRODUCT' ?>
            </div>

            <section class="page-header">

                <div>

                    <p class="eyebrow">
                        PRODUCT MANAGEMENT
                    </p>

                    <h1>
                        <?= $isEditing ? 'Edit product' : 'Add product' ?><span class="title-period">.</span>
                    </h1>

                    <p class="page-description">
                        <?= $isEditing
                            ? 'Make thoughtful changes to your collection.'
                            : 'Introduce a new addition to the Bloom collection.' ?>
                    </p>

                </div>

                <a href="products.php" class="back-button">
                    ← Back to products
                </a>

            </section>


            <section class="form-section">

                <div class="form-heading">

                    <div>
                        <h2>Product details</h2>
                        <p>Complete the information below.</p>
                    </div>

                    <span class="required-note">* Required fields</span>

                </div>


                <?php if (!empty($errors)): ?>

                    <div class="form-alert error">

                        <strong>Please correct the following:</strong>

                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>

                    </div>

                <?php endif; ?>


                <?php if (isset($success)): ?>

                    <div class="form-alert success">
                        <?= e($success) ?>
                    </div>

                <?php endif; ?>


                <form method="POST" action="product_form.php<?= $isEditing ? '?id=' . urlencode($_GET['id']) : '' ?>">

                    <div class="form-grid">

                        <!-- PRODUCT NAME -->

                        <div class="form-group full-width">

                            <label for="name">
                                Product name <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="<?= e($product['name']) ?>"
                                placeholder="e.g. Garden Rose Bouquet"
                                required
                            >

                        </div>


                        <!-- CATEGORY -->

                        <div class="form-group">

                            <label for="category">
                                Category <span>*</span>
                            </label>

                            <select
                                id="category"
                                name="category"
                                required
                            >

                                <option value="">Select category</option>

                                <option value="1"
                                    <?= $product['category'] == '1' ? 'selected' : '' ?>>
                                    Ready-made bouquets
                                </option>

                                <option value="2"
                                    <?= $product['category'] == '2' ? 'selected' : '' ?>>
                                    Greenery
                                </option>

                                <option value="3"
                                    <?= $product['category'] == '3' ? 'selected' : '' ?>>
                                    Wedding flowers
                                </option>

                                <option value="4"
                                    <?= $product['category'] == '4' ? 'selected' : '' ?>>
                                    Dried flowers
                                </option>

                                <option value="5"
                                    <?= $product['category'] == '5' ? 'selected' : '' ?>>
                                    Plants
                                </option>

                            </select>

                        </div>


                        <!-- PRICE -->

                        <div class="form-group">

                            <label for="price">
                                Price (KGS) <span>*</span>
                            </label>

                            <div class="input-with-suffix">

                                <input
                                    type="number"
                                    id="price"
                                    name="price"
                                    min="0"
                                    step="1"
                                    value="<?= e($product['price']) ?>"
                                    placeholder="4500"
                                    required
                                >

                                <span>сом</span>

                            </div>

                        </div>


                        <!-- STOCK -->

                        <div class="form-group">

                            <label for="stock">
                                Stock quantity <span>*</span>
                            </label>

                            <input
                                type="number"
                                id="stock"
                                name="stock"
                                min="0"
                                step="1"
                                value="<?= e($product['stock']) ?>"
                                placeholder="10"
                                required
                            >

                        </div>


                        <!-- DESCRIPTION -->

                        <div class="form-group full-width">

                            <label for="description">
                                Product description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="5"
                                placeholder="Describe the flowers, arrangement and details..."
                            ><?= e($product['description']) ?></textarea>

                        </div>

                    </div>


                    <!-- FORM ACTIONS -->

                    <div class="form-actions">

                        <a href="products.php" class="cancel-button">
                            Cancel
                        </a>

                        <button type="submit" class="primary-button">
                            <?= $isEditing ? 'Save changes' : 'Create product' ?>
                        </button>

                    </div>

                </form>

            </section>


            <footer class="page-footer">

                <span>Bloom Administration</span>

                <span>Made with care, for flowers.</span>

            </footer>

        </div>

    </main>

</div>

</body>
</html>

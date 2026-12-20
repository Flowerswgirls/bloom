<?php
// Only administrators can add or edit products.
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Get the shared database connection.
$pdo = db();

// --------------------------------------------------
// 1. DETERMINE WHETHER WE ARE ADDING OR EDITING
// --------------------------------------------------

$productId = null;
$isEditing = false;

// If an ID is present in the URL, validate it.
if (isset($_GET['id'])) {
    $productId = filter_var(
        $_GET['id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($productId === false) {
        show_404();
    }

    $isEditing = true;
}

// Default empty values for a new product.
$product = [
    'name' => '',
    'category_id' => '',
    'price' => '',
    'stock' => '',
    'description' => '',
    'image' => 'placeholder.jpg',
    'is_featured' => 0
];

// --------------------------------------------------
// 2. LOAD EXISTING PRODUCT WHEN EDITING
// --------------------------------------------------

if ($isEditing) {
    $statement = $pdo->prepare(
        'SELECT id, name, category_id, price, stock, description, image, is_featured
         FROM products
         WHERE id = ?
         LIMIT 1'
    );

    $statement->execute([$productId]);
    $existingProduct = $statement->fetch();

    // Show 404 if the requested product doesn't exist.
    if (!$existingProduct) {
        show_404();
    }

    $product = $existingProduct;
}

// --------------------------------------------------
// 3. LOAD CATEGORIES FROM THE DATABASE
// --------------------------------------------------

$categoryStatement = $pdo->query(
    'SELECT id, name FROM categories ORDER BY name ASC'
);

$categories = $categoryStatement->fetchAll();

// --------------------------------------------------
// 4. PROCESS THE FORM
// --------------------------------------------------

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token before processing submitted data.
    verify_csrf();

    // Keep submitted values if validation fails.
    $product['name'] = post_str('name');
    $product['category_id'] = post_str('category_id');
    $product['price'] = post_str('price');
    $product['stock'] = post_str('stock');
    $product['description'] = post_str('description');
    // A checkbox is only sent when ticked.
    $product['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;

    // Validate product name.
    if (!validate_required($product['name'])) {
        $errors[] = 'Product name is required.';
    } elseif (!validate_length($product['name'], 2, 120)) {
        $errors[] = 'Product name must contain between 2 and 120 characters.';
    }

    // Validate category ID.
    $categoryId = validate_int($product['category_id'], 1);

    if ($categoryId === null) {
        $errors[] = 'Please select a valid category.';
    } else {
        // Make sure the selected category actually exists.
        $categoryCheck = $pdo->prepare(
            'SELECT id FROM categories WHERE id = ? LIMIT 1'
        );

        $categoryCheck->execute([$categoryId]);

        if (!$categoryCheck->fetch()) {
            $errors[] = 'The selected category does not exist.';
        }
    }

    // Validate price. The database supports decimal prices.
    $price = trim($product['price']);

    if (
        $price === '' ||
        !is_numeric($price) ||
        !is_finite((float) $price) ||
        (float) $price < 0 ||
        (float) $price > 99999999.99
    ) {
        $errors[] = 'Enter a valid non-negative price.';
    }

    // Validate stock quantity.
    $stock = validate_int($product['stock'], 0);

    if ($stock === null) {
        $errors[] = 'Stock must be a non-negative whole number.';
    }

    // Validate description length.
    if (strlen($product['description']) > 65535) {
        $errors[] = 'Description is too long.';
    }

    // Validate the photo (optional). We trust only what PHP sees inside the
    // file, never the file name or type the browser sends.
    $upload = $_FILES['image'] ?? null;
    $newImageTmp = null;
    $newImageExt = null;

    if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The photo could not be uploaded. Please try again.';
        } elseif ($upload['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The photo must be 2 MB or smaller.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);

            if (!isset($allowedTypes[$mime]) || getimagesize($upload['tmp_name']) === false) {
                $errors[] = 'The photo must be a JPG, PNG or WebP image.';
            } else {
                $newImageTmp = $upload['tmp_name'];
                $newImageExt = $allowedTypes[$mime];
            }
        }
    }

    // --------------------------------------------------
    // 5. SAVE PRODUCT IF THERE ARE NO VALIDATION ERRORS
    // --------------------------------------------------

    if (empty($errors)) {
        // Store the photo with a random name we choose (never the user's name),
        // inside images/uploads/. The database keeps "uploads/<name>".
        $imageName = $product['image'] ?: 'placeholder.jpg';
        $oldImage = $imageName;

        if ($newImageTmp !== null) {
            $fileName = bin2hex(random_bytes(12)) . '.' . $newImageExt;

            if (move_uploaded_file($newImageTmp, __DIR__ . '/../images/uploads/' . $fileName)) {
                $imageName = 'uploads/' . $fileName;
            } else {
                $errors[] = 'The photo could not be saved. Please try again.';
            }
        }
    }

    if (empty($errors)) {
        try {
            if ($isEditing) {

                // Update an existing product.
                $update = $pdo->prepare(
                    'UPDATE products
                     SET name = ?,
                         category_id = ?,
                         price = ?,
                         stock = ?,
                         description = ?,
                         image = ?,
                         is_featured = ?
                     WHERE id = ?'
                );

                $update->execute([
                    trim($product['name']),
                    $categoryId,
                    $price,
                    $stock,
                    trim($product['description']),
                    $imageName,
                    $product['is_featured'],
                    $productId
                ]);

                // A new photo replaced an earlier uploaded one: remove the old
                // file. Photos that came with the shop (images/*.jpg) are kept.
                if ($imageName !== $oldImage && str_starts_with($oldImage, 'uploads/')) {
                    $oldPath = __DIR__ . '/../images/' . $oldImage;
                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }

                set_flash('success', 'Product updated successfully.');

            } else {

                // Insert a new product.
                // Without a photo the product keeps placeholder.jpg.
                $insert = $pdo->prepare(
                    'INSERT INTO products
                        (name, category_id, price, stock, description, image, is_featured)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );

                $insert->execute([
                    trim($product['name']),
                    $categoryId,
                    $price,
                    $stock,
                    trim($product['description']),
                    $imageName,
                    $product['is_featured']
                ]);

                set_flash('success', 'Product created successfully.');
            }

            // Return to the product list after saving.
            redirect('admin/products.php');

        } catch (PDOException $exception) {
            // Keep technical database details out of the page.
            $errors[] = 'Could not save the product. Please try again.';

            // Don't leave the new photo behind if the product was not saved.
            if ($imageName !== $oldImage && is_file(__DIR__ . '/../images/' . $imageName)) {
                unlink(__DIR__ . '/../images/' . $imageName);
            }
        }
    }
}

// --------------------------------------------------
// 6. LOAD THE SHARED BLOOM HEADER
// --------------------------------------------------

$page_title = ($isEditing ? 'Edit Product' : 'Add Product') . ' — Fialka Admin';

$extra_css = 'admin.css';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<!-- Product form heading -->
<section class="admin-form-head">
    <a class="admin-back" href="<?= e(url('admin/products.php')) ?>">← All products</a>
    <h1><?= $isEditing ? 'Edit product' : 'Add product' ?></h1>

    <p>
        <?= $isEditing
            ? 'Update the information for this product.'
            : 'Add a new product to the Fialka shop.' ?>
    </p>
</section>

<!-- Display validation errors -->
<?php if (!empty($errors)): ?>
    <div class="form-errors">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Product form -->
<section class="card admin-form-card">

    <form
        method="POST"
        action="<?= e(url(
            'admin/product_form.php' .
            ($isEditing ? '?id=' . $productId : '')
        )) ?>"
        class="auth-form"
        enctype="multipart/form-data"
    >

        <!-- Protect the form against CSRF attacks. -->
        <?= csrf_field() ?>

        <!-- Product name -->
        <div class="form-row">
            <label for="name">Product name</label>

            <input
                type="text"
                id="name"
                name="name"
                maxlength="120"
                value="<?= e($product['name']) ?>"
                placeholder="Example: Pink Rose Bouquet"
                required
            >
        </div>

        <!-- Product category -->
        <div class="form-row">
            <label for="category_id">Category</label>

            <select id="category_id" name="category_id" required>
                <option value="">Select a category</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= (string) $product['category_id'] === (string) $category['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Price and stock side by side. -->
        <div class="admin-form-pair">

        <!-- Product price -->
        <div class="form-row">
            <label for="price">Price (сом)</label>

            <input
                type="number"
                id="price"
                name="price"
                min="0"
                max="99999999.99"
                step="0.01"
                value="<?= e($product['price']) ?>"
                placeholder="Example: 45.00"
                required
            >
        </div>

        <!-- Available stock -->
        <div class="form-row">
            <label for="stock">Stock (bouquets available)</label>

            <input
                type="number"
                id="stock"
                name="stock"
                min="0"
                step="1"
                value="<?= e($product['stock']) ?>"
                placeholder="Example: 10"
                required
            >
        </div>

        </div>

        <!-- Product photo: shows the current one, a new file replaces it. -->
        <div class="form-row">
            <label for="image">Photo</label>

            <div class="admin-photo-field">
                <img
                    src="<?= e(url('images/' . ($product['image'] ?: 'placeholder.jpg'))) ?>"
                    alt="Current photo"
                    class="admin-photo-preview"
                    id="image-preview"
                >

                <div>
                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept="image/jpeg,image/png,image/webp"
                        aria-describedby="image-hint"
                    >
                    <small id="image-hint" class="admin-hint">
                        JPG, PNG or WebP, up to 2 MB.
                        <?= $isEditing ? 'Leave empty to keep the current photo.' : 'Without a photo a placeholder is shown.' ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- Product description -->
        <div class="form-row">
            <label for="description">Description</label>

            <textarea
                id="description"
                name="description"
                rows="5"
                placeholder="Describe the flowers and arrangement..."
            ><?= e($product['description']) ?></textarea>
        </div>

        <!-- Featured products are shown on the home page. -->
        <label class="admin-check">
            <input type="checkbox" name="is_featured" value="1"
                <?= (int) $product['is_featured'] === 1 ? 'checked' : '' ?>>
            <span>
                <strong>Featured</strong>
                <small>Show this bouquet in “Featured Bouquets” on the home page (the newest 4 in stock are shown).</small>
            </span>
        </label>

        <!-- Form actions -->
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary">
                <?= $isEditing ? 'Save changes' : 'Create product' ?>
            </button>

            <a
                href="<?= e(url('admin/products.php')) ?>"
                class="btn btn-secondary"
            >
                Cancel
            </a>
        </div>

    </form>

</section>

<script>
// Show the chosen photo right away, before saving.
document.getElementById('image').addEventListener('change', function () {
    if (this.files && this.files[0]) {
        document.getElementById('image-preview').src = URL.createObjectURL(this.files[0]);
    }
});
</script>

<?php
// Load the shared footer.
require __DIR__ . '/_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';
?>

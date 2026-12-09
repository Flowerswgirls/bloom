<?php
require_once __DIR__ . '/../includes/auth.php';

$id = validate_int($_GET['id'] ?? null, 1);
if ($id === null) {
    show_404();
    exit;
}

$stmt = db()->prepare(
    'SELECT p.id, p.category_id, p.name, p.description, p.price, p.stock, p.image, c.name AS category
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    show_404();
    exit;
}

$page_title = $product['name'] . ' — Fialka';
require __DIR__ . '/../includes/header.php';
?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= e(url('pages/catalog.php')) ?>" class="back-link">&larr; Back to catalog</a>
</nav>

<section class="product-detail">
    <div class="product-detail__media">
        <img
            src="<?= e(url('images/' . $product['image'])) ?>"
            alt="<?= e($product['name']) ?>"
            class="product-detail__img"
        >
        <?php if ((int) $product['stock'] === 0): ?>
            <span class="badge badge--out-of-stock">Out of stock</span>
        <?php endif; ?>
    </div>

    <div class="product-detail__info">
        <a
            href="<?= e(url('pages/catalog.php?category=' . (int) $product['category_id'])) ?>"
            class="product-detail__category"
        >
            <?= e($product['category']) ?>
        </a>

        <h1 class="product-detail__title"><?= e($product['name']) ?></h1>

        <p class="product-detail__price">
            <?= e(number_format((float) $product['price'], 0, '.', ' ')) ?> som
        </p>

        <p class="product-detail__description">
            <?= e($product['description']) ?>
        </p>

        <p class="product-detail__stock">
            <?php if ((int) $product['stock'] > 0): ?>
                In stock: <strong><?= e((string) $product['stock']) ?></strong> available
            <?php else: ?>
                <strong class="text-danger">Currently out of stock</strong>
            <?php endif; ?>
        </p>

        <?php if ((int) $product['stock'] > 0): ?>
            <form method="post" action="<?= e(url('pages/cart.php')) ?>" class="add-to-cart-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="type" value="product">
                <input type="hidden" name="id" value="<?= e((string) $product['id']) ?>">

                <div class="qty-field">
                    <label for="qty">Quantity</label>
                    <input
                        type="number"
                        id="qty"
                        name="qty"
                        value="1"
                        min="1"
                        max="<?= e((string) $product['stock']) ?>"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">Add to cart</button>
            </form>
        <?php else: ?>
            <button type="button" class="btn btn-disabled" disabled>Out of stock</button>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
<?php
require_once __DIR__ . '/includes/auth.php';

$featured = db()->query(
    'SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_featured = 1 AND p.stock > 0
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 4'
)->fetchAll();

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$page_title = 'Fialka — Fresh Bouquets';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero__content">
        <h1>Welcome to Fialka</h1>
        <p>Handcrafted bouquets and custom floral arrangements in Naryn.</p>
        <div class="hero__actions">
            <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">Browse catalog</a>
        </div>
    </div>
</section>

<?php if (!empty($categories)): ?>
    <section class="home-section">
        <h2>Shop by Category</h2>
        <div class="category-row">
            <?php foreach ($categories as $cat): ?>
                <a
                    href="<?= e(url('pages/catalog.php?category=' . (int) $cat['id'])) ?>"
                    class="category-pill"
                >
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="home-section">
    <div class="section-header">
        <h2>Featured Bouquets</h2>
        <a href="<?= e(url('pages/catalog.php')) ?>" class="section-link">View all &rarr;</a>
    </div>

    <?php if (empty($featured)): ?>
        <p class="empty-note">Featured bouquets are coming soon.</p>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($featured as $p): ?>
                <article class="product-card">
                    <a href="<?= e(url('pages/product.php?id=' . (int) $p['id'])) ?>" class="product-card__media">
                        <img
                            src="<?= e(url('images/' . $p['image'])) ?>"
                            alt="<?= e($p['name']) ?>"
                            class="product-card__img"
                        >
                    </a>

                    <div class="product-card__body">
                        <span class="product-card__category"><?= e($p['category']) ?></span>
                        <h3 class="product-card__title">
                            <a href="<?= e(url('pages/product.php?id=' . (int) $p['id'])) ?>">
                                <?= e($p['name']) ?>
                            </a>
                        </h3>
                        <p class="product-card__price">
                            <?= e(number_format((float) $p['price'], 0, '.', ' ')) ?> som
                        </p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="builder-cta">
    <div class="builder-cta__content">
        <h2>Build your own bouquet</h2>
        <p>Choose your flowers, greenery, and wrapping stem by stem.</p>
    </div>
    <!-- Check includes/header.php to confirm Builder link matches pages/builder.php -->
    <a href="<?= e(url('pages/builder.php')) ?>" class="btn btn-primary">Start building</a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

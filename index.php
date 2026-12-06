<?php
$page_title = 'Fialka — Fresh Bouquets';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card" style="margin-bottom: 2rem;">
  <h1>Welcome to Fialka</h1>
  <p>Handcrafted bouquets and custom floral arrangements in Naryn.</p>
  <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">Browse Catalog</a>
</section>

<section>
  <h2>Featured Bouquets</h2>
  <div class="product-grid">
    <article class="product-card">
      <h3>Blush Peony Mix</h3>
      <p>Soft pink peonies with eucalyptus.</p>
      <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">View</a>
    </article>
    <article class="product-card">
      <h3>Classic Red Roses</h3>
      <p>Freshly cut long-stem red roses.</p>
      <a href="<?= e(url('pages/catalog.php')) ?>" class="btn btn-primary">View</a>
    </article>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

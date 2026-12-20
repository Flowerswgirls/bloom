<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$cart_count = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach (['products', 'custom'] as $bucket) {
        if (!empty($_SESSION['cart'][$bucket]) && is_array($_SESSION['cart'][$bucket])) {
            $cart_count += array_sum(array_map('intval', $_SESSION['cart'][$bucket]));
        }
    }
}

$current_page = basename($_SERVER['SCRIPT_NAME']);

function nav_item(string $path, string $label, string $current): string
{
    $active = (basename($path) === $current);
    return '<li><a href="' . e(url($path)) . '"'
        . ($active ? ' class="active" aria-current="page"' : '')
        . '>' . e($label) . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title><?= e(isset($page_title) ? $page_title . ' — Fialka' : 'Fialka — Fresh Bouquets') ?></title>
 <link rel="icon" type="image/png" href="<?= e(url('images/uploads/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/style.css?v=4')) ?>">
  <?php if (!empty($extra_css)): ?>
    <link rel="stylesheet" href="<?= e(url('css/' . ltrim($extra_css, '/'))) ?>">
  <?php endif; ?>
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to content</a>
  <header class="site-header">
    <div class="container nav-bar">
      <a href="<?= e(url('index.php')) ?>" class="brand-logo">
    <img src="<?= e(url('images/uploads/favicon.png')) ?>" alt="" class="brand-logo__img">
    Fialka
</a>
      <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle navigation">
        ☰
      </button>

      <nav aria-label="Main navigation">
        <ul class="nav-links" id="primary-nav">
                <?= nav_item('pages/catalog.php', 'Catalog', $current_page) ?>

          <?php if (!is_admin()): ?>
            <?= nav_item('pages/builder.php', 'Build a bouquet', $current_page) ?>
            <?= nav_item('pages/contact.php', 'Contact', $current_page) ?>
          <?php endif; ?>

          <?php if (is_logged_in() && is_admin()): ?>
            <!-- Admin: Catalog · Products · Orders · Messages · Logout -->
            <?= nav_item('admin/products.php', 'Products', $current_page) ?>
            <?= nav_item('admin/orders.php', 'Orders', $current_page) ?>
            <?= nav_item('admin/messages.php', 'Messages', $current_page) ?>
            <li><a href="<?= e(url('pages/logout.php')) ?>">Logout</a></li>

          <?php elseif (is_logged_in()): ?>
            <!-- Customer: Catalog · Build a bouquet · Contact · Cart · My account · Logout -->
            <?= nav_item('pages/cart.php', 'Cart (' . (int) $cart_count . ')', $current_page) ?>
            <?= nav_item('pages/account.php', 'My account', $current_page) ?>
            <li><a href="<?= e(url('pages/logout.php')) ?>">Logout</a></li>

          <?php else: ?>
            <!-- Guest: Catalog · Build a bouquet · Contact · Cart · Login · Register -->
            <?= nav_item('pages/cart.php', 'Cart (' . (int) $cart_count . ')', $current_page) ?>
            <?= nav_item('pages/login.php', 'Login', $current_page) ?>
            <?= nav_item('pages/register.php', 'Register', $current_page) ?>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main-content">
    <div class="container">
      <div class="flash-area"><?php show_flash(); ?></div>
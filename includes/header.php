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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title ?? 'Fialka') ?></title>
  <link rel="stylesheet" href="<?= e(url('css/style.css?v=3')) ?>">
  <?php if (!empty($extra_css)): ?>
    <link rel="stylesheet" href="<?= e(url('css/' . ltrim($extra_css, '/'))) ?>">
  <?php endif; ?>
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to content</a>
  <header class="site-header">
    <div class="container nav-bar">
      <a href="<?= e(url('index.php')) ?>" class="brand-logo">Fialka</a>

      <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="primary-nav" aria-label="Toggle navigation">
        ☰
      </button>

      <nav aria-label="Main navigation">
        <ul class="nav-links" id="primary-nav">
         
          <li><a href="<?= e(url('pages/catalog.php')) ?>">Catalog</a></li>

           <?php if (!is_admin()): ?>
            <li><a href="<?= e(url('pages/builder.php')) ?>">Build a bouquet</a></li>
          <?php endif; ?>

          <?php if (!is_admin()): ?>
            <li><a href="<?= e(url('pages/contact.php')) ?>">Contact</a></li>
          <?php endif; ?>

          <?php if (is_logged_in() && is_admin()): ?>
            <!-- Admin: Catalog · Contact · Admin · Logout -->
            <li><a href="<?= e(url('admin/index.php')) ?>">Admin</a></li>
            <li><a href="<?= e(url('pages/logout.php')) ?>">Logout</a></li>

          <?php elseif (is_logged_in()): ?>
            <!-- Customer: Catalog · Build a bouquet · Contact · Cart · My account · Logout -->
            <li><a href="<?= e(url('pages/cart.php')) ?>">Cart (<?= (int)$cart_count ?>)</a></li>
            <li><a href="<?= e(url('pages/account.php')) ?>">My account</a></li> 
            <li><a href="<?= e(url('pages/logout.php')) ?>">Logout</a></li> 
          <?php else: ?>

             <!-- Guest: Catalog · Build a bouquet · Contact · Cart · Login · Register -->
            <li><a href="<?= e(url('pages/cart.php')) ?>">Cart (<?= (int)$cart_count ?>)</a></li>
            <li><a href="<?= e(url('pages/login.php')) ?>">Login</a></li>
            <li><a href="<?= e(url('pages/register.php')) ?>">Register</a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  </header>

  <main  id="main-content">
    <div class="container">
      <div class="flash-area"><?php show_flash(); ?></div>
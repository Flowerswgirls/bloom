<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
} 

if (file_exists(__DIR__ . '/functions.php')) {
    require_once __DIR__ . '/functions.php';
}
if (file_exists(__DIR__ . '/auth.php')) {
    require_once __DIR__ . '/auth.php';
}


if (!function_exists('e')) {
    function e($text): string {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = preg_replace('#/(pages|admin)$#', '', rtrim($scriptDir, '/'));
        $path = ltrim($path, '/');
        return $path === '' ? ($base ?: '') . '/' : ($base ?: '') . '/' . $path;
    }
}

$is_logged_in = function_exists('is_logged_in')
    ? is_logged_in()
    : !empty($_SESSION['user_id']);

$is_admin = $is_logged_in && (($_SESSION['role'] ?? '') === 'admin');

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
  <title><?= e($page_title ?? 'Bloom') ?></title>
  <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
  <?php if (!empty($extra_css)): ?>
    <link rel="stylesheet" href="<?= e(url('css/' . ltrim($extra_css, '/'))) ?>">
  <?php endif; ?>
</head>
<body>
  <header class="site-header">
    <div class="container nav-bar">
      <a href="<?= e(url('index.php')) ?>" class="brand-logo">Bloom</a>

      <nav aria-label="Main navigation">
        <ul class="nav-links">
          <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
          <li><a href="<?= e(url('pages/catalog.php')) ?>">Catalog</a></li>
          <li><a href="<?= e(url('pages/builder.php')) ?>">Builder</a></li>
          <li><a href="<?= e(url('pages/cart.php')) ?>">Cart (<?= (int)$cart_count ?>)</a></li>
          <li><a href="<?= e(url('pages/contact.php')) ?>">Contact</a></li>

          <?php if ($is_logged_in): ?>
            <li><a href="<?= e(url('pages/orders.php')) ?>">My Orders</a></li>
            <li><a href="<?= e(url('pages/saved_bouquets.php')) ?>">Saved Bouquets</a></li>
            <li><a href="<?= e(url('pages/account.php')) ?>">Account</a></li>
            <?php if ($is_admin): ?>
              <li><a href="<?= e(url('admin/products.php')) ?>">Admin</a></li>
            <?php endif; ?>
            <li><a href="<?= e(url('pages/logout.php')) ?>">Logout</a></li>
          <?php else: ?>
            <li><a href="<?= e(url('pages/login.php')) ?>">Login</a></li>
            <li><a href="<?= e(url('pages/register.php')) ?>">Register</a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <?php if (function_exists('show_flash')): ?>
        <?php show_flash(); ?>
      <?php endif; ?>
      
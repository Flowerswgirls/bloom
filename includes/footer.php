</div>
  </main>

  <footer class="site-footer">
    <div class="container">
   <div class="site-footer__inner">
        <a href="<?= e(url('index.php')) ?>" class="site-footer__brand">Fialka</a>

        <ul class="site-footer__links">
          <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
          <li><a href="<?= e(url('pages/catalog.php')) ?>">Catalog</a></li>
          <li><a href="<?= e(url('pages/builder.php')) ?>">Builder</a></li>
          <li><a href="<?= e(url('pages/cart.php')) ?>">Cart</a></li>
          <li><a href="<?= e(url('pages/contact.php')) ?>">Contact</a></li>
          <?php if (is_logged_in()): ?>
            <li><a href="<?= e(url('pages/account.php')) ?>">Account</a></li>
          <?php else: ?>
            <li><a href="<?= e(url('pages/login.php')) ?>">Login</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <p class="site-footer__copy">
        &copy; <?= date('Y') ?> Fialka — Handcrafted bouquets &amp; custom floral arrangements in Naryn.
      </p>
    </div>
  </footer>

  <script>
    (function () {
      const toggle = document.getElementById('nav-toggle');
      const nav = document.getElementById('primary-nav');
      if (toggle && nav) {
        toggle.addEventListener('click', function () {
          const isOpen = nav.classList.toggle('open');
          toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
      }
    })();
  </script>
</body>
</html>
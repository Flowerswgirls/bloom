</div>
  </main>

  <footer class="site-footer">
    <div class="container">
      Fialka — Handcrafted bouquets &amp; custom floral arrangements.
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
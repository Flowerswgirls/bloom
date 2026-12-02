<?php
$page_title = 'Bouquet builder';
$extra_css = 'builder.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="builder">
  <h1>Build your bouquet</h1>
  <p>Choose your stems. The total will update as you go.</p>

  <form method="post" action="builder.php" class="builder-layout">
    <!-- CSRF field will go here later -->

    <section class="builder-stems" aria-label="Choose stems">
      <p>
        <label for="palette">Colour palette</label>
        <select id="palette" name="palette">
          <option value="">All colours</option>
          <option value="pink">Pink</option>
          <option value="white">White</option>
          <option value="red">Red</option>
        </select>
      </p>

      <h2>Flowers</h2>
      <ul class="stem-list">
        <li class="stem">
          <span class="stem-name">Pink rose</span>
          <span class="stem-price">$2.00</span>
          <label for="stem-1" class="visually-hidden">Quantity of pink rose</label>
          <input type="number" id="stem-1" name="stems[1]" min="0" max="50" value="0">
        </li>
        <li class="stem">
          <span class="stem-name">White tulip</span>
          <span class="stem-price">$1.50</span>
          <label for="stem-2" class="visually-hidden">Quantity of white tulip</label>
          <input type="number" id="stem-2" name="stems[2]" min="0" max="50" value="0">
        </li>
      </ul>

      <h2>Greenery</h2>
      <ul class="stem-list">
        <li class="stem">
          <span class="stem-name">Eucalyptus</span>
          <span class="stem-price">$1.00</span>
          <label for="stem-3" class="visually-hidden">Quantity of eucalyptus</label>
          <input type="number" id="stem-3" name="stems[3]" min="0" max="50" value="0">
        </li>
      </ul>

      <h2>Fillers</h2>
      <ul class="stem-list">
        <li class="stem">
          <span class="stem-name">Baby's breath</span>
          <span class="stem-price">$0.80</span>
          <label for="stem-4" class="visually-hidden">Quantity of baby's breath</label>
          <input type="number" id="stem-4" name="stems[4]" min="0" max="50" value="0">
        </li>
      </ul>

      <h2>Wrap</h2>
      <ul class="stem-list">
        <li class="stem">
          <span class="stem-name">Kraft paper</span>
          <span class="stem-price">$1.20</span>
          <label for="stem-5" class="visually-hidden">Quantity of kraft paper</label>
          <input type="number" id="stem-5" name="stems[5]" min="0" max="50" value="0">
        </li>
      </ul>
    </section>

    <aside class="builder-summary" aria-label="Your bouquet">
      <h2>Your bouquet</h2>
      <p>
        <label for="bouquet-name">Bouquet name</label>
        <input type="text" id="bouquet-name" name="name" maxlength="100">
      </p>
      <p class="builder-total">Total: <strong>$0.00</strong></p>
      <button type="submit" name="action" value="save">Save bouquet</button>
      <button type="submit" name="action" value="add_to_cart">Add to cart</button>
    </aside>
  </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

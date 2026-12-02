<?php
$page_title = 'Cart';
$extra_css = 'builder.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="cart">
  <h1>Your cart</h1>

  <table class="cart-table">
    <thead>
      <tr>
        <th>Item</th>
        <th>Price</th>
        <th>Quantity</th>
        <th>Subtotal</th>
        <th><span class="visually-hidden">Remove</span></th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>Small gift posy</td>
        <td>$25.00</td>
        <td>
          <form method="post" action="cart.php">
            <label for="qty-1" class="visually-hidden">Quantity</label>
            <input type="number" id="qty-1" name="qty" min="1" max="50" value="1">
            <button type="submit" name="action" value="update">Update</button>
          </form>
        </td>
        <td>$25.00</td>
        <td>
          <form method="post" action="cart.php">
            <button type="submit" name="action" value="remove">Remove</button>
          </form>
        </td>
      </tr>
    </tbody>
  </table>

  <p class="cart-total">Total: <strong>$25.00</strong></p>

  <p>
    <a href="catalog.php">Continue shopping</a>
    <a href="checkout.php" class="button">Go to checkout</a>
  </p>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
 # Bloom: team contracts

Everyone builds against these names. Change one only after telling the other three. Each person edits only their own section.

## M1 - Asel: session, helpers, database

### How to start every page

```php
<?php
require_once __DIR__ . '/../includes/auth.php';   // pages/*.php and admin/*.php
// index.php in the root:  require_once __DIR__ . '/includes/auth.php';

// ... protect, handle POST, load data ...

$page_title = 'My page';          // M2 header.php reads this
// $extra_css = 'builder.css';    // optional page stylesheet
require __DIR__ . '/../includes/headыer.php';
?>
... HTML ...
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

`auth.php` loads `functions.php` and `db.php`, starts the session and turns on error handling.
**Do not output anything before it** (no HTML, no spaces before `<?php`).

### Layout rules (agreed with M2)

- `header.php` opens `<main>` after the flash area; `footer.php` closes it. Pages put their content in `<section class="container ...">`.
- `header.php` and `footer.php` use only functions (`current_user()`, `url()`, `e()`, `show_flash()`), not global variables, because `show_403()` and `show_404()` include them from inside a function. The only variables they read are `$page_title` and `$extra_css`.
- Logout is a POST with a CSRF token (`pages/logout.php` shows a confirmation button if opened with a plain link).
- Product images are file names inside `images/`. `products.image` defaults to `placeholder.jpg`.

### Session keys (set by login)

| Key | Type | Meaning |
|-----|------|---------|
| `$_SESSION['user_id']` | int | id in `users` |
| `$_SESSION['name']` | string | display name |
| `$_SESSION['role']` | string | `customer` or `admin` |

### Helper functions

| Function | What it does |
|----------|--------------|
| `db()` | shared PDO connection (exceptions on). `$pdo` also exists at page level |
| `e($text)` | escape for HTML. Use on every echo |
| `url($path)` | link inside the project: `url('pages/catalog.php?sort=price_asc')`; escape with `e()` in attributes |
| `redirect($path)` | redirect to a project path and stop |
| `csrf_field()` | hidden token input for every POST form |
| `verify_csrf()` | call at the start of every POST handler; wrong token = 403 page |
| `set_flash($type, $msg)` | type: `success`, `error`, `info`, `warning`. Shown once |
| `show_flash()` | prints the messages (called by `header.php`) |
| `validate_required($v)`, `validate_email($v)`, `validate_length($v, $min, $max)` | return true/false |
| `validate_int($v, $min = null, $max = null)` | returns the **int or null**; check with `=== null` |
| `post_str($key)`, `get_str($key)` | trimmed text from POST/GET, `''` if missing or an array |
| `current_user()` | `['id', 'name', 'role']` or `null` |
| `is_logged_in()`, `is_admin()` | booleans (`is_admin()` is for menus only) |
| `require_login()` | guests go to the login page and come back |
| `require_admin()` | guests go to login, customers get 403; role re-checked in the database |
| `show_404()`, `show_403($message = '')` | render the error page and stop |

Example, a page that takes an id:

```php
$id = validate_int($_GET['id'] ?? null, 1);
if ($id === null) { show_404(); }
$stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { show_404(); }
```

### Database contract

- Tables: `users`, `categories`, `products`, `flowers`, `custom_bouquets`, `custom_bouquet_items`, `orders`, `order_items`, `messages`. Full definitions in `sql/bloom.sql`.
- `flowers`: `id`, `name`, `type` (`flower`, `greenery`, `filler`, `wrap`), `color`, `palette` (`warm`, `cool`, `pastel`, `neutral`), `price`, `stock`.
- `orders.status` is `pending`, `confirmed`, `delivered` or `cancelled`.
- `order_items`: `product_id` and `custom_bouquet_id` are both nullable (a line uses one of them); `item_name`, `unit_price`, `quantity` are the snapshot.
- Only Asel edits `bloom.sql`. Need a column? Post `Need: table.column (type)` in the group chat.

### Test accounts

`admin@bloom.test` / `Admin123!`, `aigul@bloom.test` and `bakyt@bloom.test` / `Customer123!`


## M3 - Aitunuk: builder, cart, checkout

### Cart (session)

```php
$_SESSION['cart'] = [
    'products' => [product_id => qty],          // ready-made bouquets from `products`
    'custom'   => [custom_bouquet_id => qty],   // saved bouquets from `custom_bouquets` (added with the save task)
];
```

- The cart stores only ids and quantities. Names and prices are always read from the database.
- Quantity is 1 to 50 and never more than the stock.
- Cart count for the header: `array_sum($_SESSION['cart']['products'] ?? []) + array_sum($_SESSION['cart']['custom'] ?? [])`

### Cart POST (`pages/cart.php`)

| Field | Values |
|-------|--------|
| `action` | `add`, `update`, `remove`, `clear` |
| `type` | `product` or `custom` (custom bouquets are added only by the builder, so for them the cart accepts only `update` and `remove`) |
| `id` | product id (not needed for `clear`) |
| `qty` | 1 to 50 |
| `csrf_token` | from `csrf_field()` |

After every POST the page redirects back to `pages/cart.php`, so a refresh never submits twice.

### "Add to cart" form for a product page

```php
<form method="post" action="<?= e(url('pages/cart.php')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <input type="hidden" name="type" value="product">
  <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
  <input type="number" name="qty" min="1" max="50" value="1">
  <button type="submit">Add to cart</button>
</form>
```

### Builder POST (`pages/builder.php`)

Fields: `action` (`save` or `add_to_cart`), `name`, `stems[flower_id] = quantity`, `csrf_token`. Guests are sent to the login page. The server checks every id, quantity (0 to 50, at most 100 stems) and the stock, then saves the bouquet in one transaction in `custom_bouquets` and `custom_bouquet_items`. `add_to_cart` also sets `$_SESSION['cart']['custom'][bouquet_id] = 1`.

### Functions in `includes/orders.php`

`format_price($amount)`, `cart_lines()`, `cart_total($lines)`, `create_order($userId, $data, $lines)`, `create_custom_bouquet($userId, $name, $stems)`.

### Prices

Show every price with `format_price($amount)` from `includes/orders.php` (it prints `45.00 сом`). Do not type a currency symbol by hand.


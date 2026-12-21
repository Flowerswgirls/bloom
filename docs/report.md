# Fialka (Bloom) - online flower shop: project report

Course project, December 2026. Repository: `github.com/Flowerswgirls/bloom`.

## 1. The project

Fialka is an online flower shop built with plain **PHP, MySQL, HTML, CSS and a little JavaScript** (no frameworks). Visitors browse ready-made bouquets or build their own bouquet from single stems, order with cash on delivery and follow their orders. The shop owner manages products, orders and customer messages in an admin panel.

How to install and run it: see `README.md`.

## 2. Team and responsibilities

| Member | Role | Main files | Report |
|--------|------|------------|--------|
| Asel (M1) | Architecture, database, login and security | `sql/bloom.sql`, `includes/db.php`, `functions.php`, `auth.php`, `error.php`, login, register, logout, 403, 404, `README.md` | [report/m1-asel.md](report/m1-asel.md) |
| Khojabegim (M2) | Shared design, home page and catalog | `includes/header.php`, `footer.php`, `css/style.css`, `index.php`, `pages/catalog.php`, `pages/product.php` | `report/m2-khojabegim.md` |
| Aitunuk (M3) | Bouquet builder, cart and checkout | `pages/builder.php`, `cart.php`, `checkout.php`, `order_success.php`, `includes/orders.php`, `css/builder.css`, `js/builder.js` | `report/m3-aitunuk.md` |
| Aruuke (M4) | Customer account, contact form and admin panel | `pages/account.php`, `orders.php`, `saved_bouquets.php`, `contact.php`, `_order_cancel.php`, `admin/*`, `css/account.css`, `css/admin.css` | [report/m4-aruuke.md](report/m4-aruuke.md) |

The names, functions and data formats we all build against are in `docs/CONTRACTS.md` (one section per member).

## 3. How the site works

```
Browser ──► Apache ──► PHP page ──► includes/auth.php (session, helpers, database)
                          │
                          ├── reads / writes MySQL with prepared statements (PDO)
                          ▼
                 header.php + page HTML + footer.php ──► Browser
```

- Every page starts with `includes/auth.php`, which starts the session and loads the helpers (`e()`, `url()`, `csrf_field()`, `require_login()` ...) and the database connection.
- The shared layout (`header.php`, `footer.php`, `style.css`) gives every page the same menu, colours and buttons. Pages can add one extra stylesheet.
- The cart lives in the session and stores only ids and quantities. Names and prices are always read from the database.
- Placing an order is one database transaction: the order, its items and the stock change together or not at all. Cancelling is the reverse, also in one transaction.

### Database

9 tables: `users`, `categories`, `products`, `flowers`, `custom_bouquets`, `custom_bouquet_items`, `orders`, `order_items`, `messages` (full definitions in `sql/bloom.sql`).
`order_items` keeps the item name and price at the time of the order, so old orders stay correct when a product changes or is deleted.

## 4. What a customer can do

1. Browse the home page and the catalog (search, category, price sort) and open a product. *(M2)*
2. Build a bouquet from single stems by type and colour, save it, add it to the cart. *(M3)*
3. Change quantities in the cart and order with cash on delivery. *(M3)*
4. Register, log in and out. *(M1)*
5. Change their profile and password, see their orders, cancel a pending order, order a saved bouquet again. *(M4)*
6. Write to the shop through the contact form. *(M4)*

## 5. What the admin can do *(M4)*

- Dashboard with what needs attention today.
- Add, edit and delete products, with photo upload and a "Featured" checkbox.
- Add or remove stems for the bouquet builder, and see what is running low.
- Search and filter orders, move them from pending to confirmed to delivered, or cancel them (stock is returned).
- Read, filter, answer and delete customer messages.

## 6. Security

The team follows `docs/security-checklist.md`:

| Risk | Protection |
|------|------------|
| SQL injection | Prepared statements everywhere |
| XSS | Every value printed with `e()` |
| CSRF | Token in every POST form, checked with `verify_csrf()` |
| Passwords | `password_hash()` / `password_verify()`, new session id after login |
| Access | `require_login()` and `require_admin()`; customer data read with `WHERE user_id = ?` |
| Prices | Always taken from the database, never from the form |
| Errors | Friendly 403 / 404 / 500 pages; details only in the log |
| Uploads | Type checked from the file content, 2 MB limit, random file names, not in Git |

## 7. Testing

Each member keeps a test table in `tests/` (steps, expected and actual result, pass or fail, tester, date).

| File | Area | Tests |
|------|------|-------|
| `tests/m1-tests.md` | Register, login, logout, access, errors | 35 |
| `tests/m2-tests.md` | Home, catalog, product | |
| `tests/m3-tests.md` | Builder, cart, checkout | |
| `tests/m4-tests.md` | Account, orders, contact, admin | 47 (all passed) |

## 8. Screenshots

In `docs/screenshots/`. Admin panel and customer account: `m4-01` to `m4-11`.

## 9. Teamwork

- Each member worked on their own branch and opened a pull request; another member reviewed it before it was merged into `main`.
- Shared rules (helper names, cart format, page layout) were agreed in `docs/CONTRACTS.md` before coding.
- Changes to another member's files were made only with their permission (for example the shared button style and the page titles).

## 10. What we would do next

- Online payment instead of cash on delivery.
- Email notifications when an order is confirmed or delivered.
- Delivery time slots and a limit of orders per day.

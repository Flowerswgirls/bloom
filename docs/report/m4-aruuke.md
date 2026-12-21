# M4 - Aruuke: customer account, contact form and admin panel

## 1. My part of the project

I built everything a customer does **after** ordering and everything the **shop owner** does:

| Area | Files |
|------|-------|
| Customer account | `pages/account.php`, `pages/orders.php`, `pages/saved_bouquets.php`, `pages/_account_nav.php`, `pages/_account_nav_end.php`, `pages/_order_cancel.php` |
| Contact form | `pages/contact.php` |
| Admin panel | `admin/index.php`, `admin/products.php`, `admin/product_form.php`, `admin/stems.php`, `admin/orders.php`, `admin/messages.php`, `admin/_nav.php`, `admin/_nav_end.php` |
| Styles | `css/account.css`, `css/admin.css` |
| Docs | `tests/m4-tests.md`, this report, `docs/report.md`, my part of `docs/CONTRACTS.md`, `docs/screenshots/` |

About 4,000 lines of PHP and CSS in 22 commits. Every change went through a pull request that a teammate reviewed.

## 2. Customer account

- **Profile.** The customer changes their name and email (the email must not belong to another account) and their password. To change the password they must type the current one; the new one needs 8 to 72 characters with a letter and a digit. It is saved with `password_hash()`.
- **My orders.** Every order with its items, delivery date, address and a progress line (Pending, Confirmed, Delivered), newest first, plus "Orders" and "Total spent" (cancelled orders are not counted). The items come from `order_items`, which stores the name and price at the time of the order, so an old order does not change when the shop changes a price.
- **Cancel an order.** A customer can cancel an order while it is still `pending`. After the shop confirms it, only the shop can cancel it.
- **Saved bouquets.** Bouquets built in the builder (Aitunuk's page) are listed with their stems and today's price. The customer can add one to the cart again or delete it.

## 3. Contact form

Anyone can send a message. Name (2 to 80 characters), a valid email and a message (10 to 5,000 characters) are checked on the server. A logged-in customer finds the name and email already filled in. Messages are saved in the `messages` table and read in the admin panel.

## 4. Admin panel

Only users with the role `admin` can open it (`require_admin()` checks the role again in the database on every page).

- **Dashboard.** "What needs your attention today": new orders waiting, unread messages, products low or out of stock, total sales, a "Today" line (new orders, sales, deliveries for today) and the latest orders.
- **Products.** List with photo, price and stock badge, search by name, filter by category and stock. Add, edit and delete products. The form has a photo upload and a "Featured" checkbox (featured products are shown on the home page).
- **Stems.** Stock of the single stems for the bouquet builder, with Low and Out of stock filters. The admin types `50` to add a delivery or `-5` to remove damaged stems. The number is added to the current stock in one query, so an order placed at the same moment is not overwritten.
- **Orders.** Filter by status, search by order number, customer name or phone. Each order has a "next step" button (Pending → "Confirm order", Confirmed → "Mark as delivered") and a list to set any status. Cancelling puts the stock back.
- **Messages.** Unread messages first, filter All / Unread / Read, "Reply by email", mark as read, delete.
- On a phone (600 px or less) the tables turn into cards, so nothing scrolls sideways.

## 5. The most interesting part: cancelling an order safely

Cancelling must give back the stock **exactly once**, even if two people press "Cancel" at the same moment. `cancel_order()` in `pages/_order_cancel.php` is used by both the customer page and the admin page:

1. Start a transaction.
2. Read the order with `SELECT ... FOR UPDATE`. This locks the row, so a second request waits until the first one is finished.
3. Check that the status is allowed (customer: only `pending`; admin: anything except `cancelled`) and, for a customer, that the order is theirs.
4. Set the status to `cancelled`.
5. Give back the stock: bouquets from the catalogue to `products.stock`, and the stems of custom bouquets to `flowers.stock`. Quantities are added up first (`SUM ... GROUP BY`), because MySQL updates each row only once in an `UPDATE ... JOIN`.
6. Commit. If anything fails, roll back, so the order and the stock never disagree.

A cancelled order cannot be reopened, because its stock has already been given back.

## 6. Security

| Risk | What I did |
|------|------------|
| SQL injection | Only prepared statements. Even the order search uses `LIKE ?` with the value as a parameter |
| XSS | Every value is printed with `e()`. Tested with `<script>` in a message and `<b>` in a product name |
| CSRF | Every form that changes something is a POST with `csrf_field()`; the handler calls `verify_csrf()` |
| Someone else's data | Customer queries always use `WHERE user_id = ?`. Errors for "not yours" and "does not exist" are the same, so nobody can guess other ids |
| Admin pages | `require_admin()` on every admin page |
| Photo upload | Type checked from the file content (`finfo` and `getimagesize`), not from the name; JPG, PNG or WebP only; 2 MB maximum; saved under a random name in `images/uploads/` (not in Git). The old photo is deleted when it is replaced or the product is deleted |
| Double cancel | Transaction with `FOR UPDATE` (section 5) |

## 7. Working with the team

- Kept to `docs/CONTRACTS.md`: Asel's helpers (`e()`, `csrf_field()`, `require_admin()` ...) and Aitunuk's `format_price()` and cart format.
- With their permission, I improved teammates' pages so the whole site looks the same:
  - **Asel:** login, register, logout, 403 and 404 pages (new `css/auth.css`).
  - **Aitunuk:** builder, cart, checkout and order confirmation. Ordering a custom bouquet now takes stems from `flowers.stock` (before, stems never ran out), the same bouquet is not saved twice, the cart has photos and +/− buttons, and the checkout has the order summary next to the form.
  - Same pill buttons and brand colour on every page, and page titles that say "— Fialka" only once.
- Khojabegim made the shared design (`style.css`, header, footer); my pages use her colours and buttons.

## 8. Testing

47 tests in `tests/m4-tests.md`, all run in the browser, with the database checked where stock or status changes. **47 of 47 passed.** They include tampering tests (changing ids and statuses in DevTools, wrong CSRF tokens), SQL injection in the search, XSS in messages and product names, fake photo files and phone width.

## 9. Problems and what I learned

- **Returning stock with one query.** In an `UPDATE ... JOIN`, MySQL changes each product row only once, even if the order has that product on two lines, so part of the stock would be lost. Lesson: add the quantities up first (`SUM ... GROUP BY`), then update.
- **Search found the wrong orders.** Searching "3" matched every phone number with a 3. Now a short number means an order number, and spaces in phone numbers are ignored.
- **Text inside JavaScript.** A delete button showed the product name inside `confirm('...')`. A name with a quote would break the script, so the message is now fixed text.
- **A blank line before `<?php`** in one admin file is sent to the browser before the page, which can stop redirects and the session from working. Nothing may come before `<?php`.
- **Testing like an attacker.** Most of the bugs I found came from tests where I changed values in DevTools, not from normal clicking.

## 10. Screenshots

`docs/screenshots/`:
- `m4-01-admin-dashboard.jpg`
- `m4-02-admin-products.jpg`
- `m4-03-admin-product-form.jpg`
- `m4-04-admin-orders.jpg`
- `m4-05-admin-messages.jpg`
- `m4-06-admin-products-phone.jpg`
- `m4-07-account-profile.jpg`
- `m4-08-my-orders.jpg`
- `m4-09-saved-bouquets.jpg`
- `m4-10-contact.jpg`
- `m4-11-admin-stems.jpg`

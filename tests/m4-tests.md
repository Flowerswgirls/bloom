# M4 tests (Aruuke): account, orders, saved bouquets, contact, admin

All tests were run in the browser on Laragon (Apache, PHP 8.3, MySQL 8.4) with the sample accounts from the README.
Checks marked *(DB)* were confirmed in the database afterwards. Test data was deleted after testing.

| ID | Area | Steps | Expected | Actual | Pass/Fail | Tester | Date |
|----|------|-------|----------|--------|-----------|--------|------|
| M4-T01 | Access | Logged out, open `pages/account.php`, `pages/orders.php`, `pages/saved_bouquets.php` | Redirect to login, then back to the page after login | Redirected to `login.php?next=pages%2F...` for all three | Pass | Aruuke | 2026-12-21 |
| M4-T02 | Access | Logged out, open `admin/index.php` and `admin/orders.php` | Redirect to login | Redirected to `login.php?next=admin%2F...` | Pass | Aruuke | 2026-12-21 |
| M4-T03 | Access | Log in as customer, open `admin/index.php`, `admin/products.php`, `admin/messages.php` | 403 "Access denied", status 403 | 403 page with status 403 on all three | Pass | Aruuke | 2026-12-21 |
| M4-T04 | Profile | As admin, change the email to an address another user has | Error, nothing saved | "This email address is already registered to another account." | Pass | Aruuke | 2026-12-21 |
| M4-T05 | Password | Change password with a wrong current password, new password `abc`, repeat `abd` | Three errors, password not changed | "current password is incorrect", "between 8 and 72 characters", "passwords do not match" | Pass | Aruuke | 2026-12-21 |
| M4-T06 | My orders | As aigul open My orders | Only aigul's orders; Bakyt's order #2 not shown | Orders #5, #4, #3, #1 shown; #2 not shown | Pass | Aruuke | 2026-12-21 |
| M4-T07 | My orders | Compare "Total spent" with the database | Sum of aigul's orders that are not cancelled | 188.40 сом on the page = `SUM(total)` in the DB *(DB)* | Pass | Aruuke | 2026-12-21 |
| M4-T08 | Cancel | Order a saved bouquet (4 × 20 stems), then press "Cancel order" on it | Status `cancelled`; stems go back to `flowers.stock` | Peony 60 → 40 after the order, back to 60 after cancelling (same for the other 3 flowers) *(DB)* | Pass | Aruuke | 2026-12-21 |
| M4-T09 | Cancel | Cancel the same order a second time | Refused, stock not returned twice | "This order can no longer be cancelled." Stock unchanged *(DB)* | Pass | Aruuke | 2026-12-21 |
| M4-T10 | Cancel | "Total spent" after cancelling | Cancelled order not counted | Still 188.40 сом | Pass | Aruuke | 2026-12-21 |
| M4-T11 | Cancel (tampering) | In DevTools change `cancel_order_id` to `2` (Bakyt's order) | Refused with the same general message | "This order can no longer be cancelled." Order #2 unchanged | Pass | Aruuke | 2026-12-21 |
| M4-T12 | Cancel (tampering) | Send a cancel for order #5, which is already confirmed | Refused (only pending orders) | Same message, status stays `confirmed` | Pass | Aruuke | 2026-12-21 |
| M4-T13 | CSRF | Send a cancel with a wrong `csrf_token` | 403 page, nothing changes | 403 "Access denied" | Pass | Aruuke | 2026-12-21 |
| M4-T14 | Saved bouquets | Press "Add to cart" on a saved bouquet | The bouquet is in the cart | Flash "was added to your cart", cart shows the bouquet | Pass | Aruuke | 2026-12-21 |
| M4-T15 | Saved bouquets (tampering) | Send `delete` with `id=999` (not mine / not existing) | Refused, nothing deleted | "That bouquet could not be found." | Pass | Aruuke | 2026-12-21 |
| M4-T16 | Contact | Logged in as aigul, open Contact | Name and email filled in | "Aigul S." and her email prefilled | Pass | Aruuke | 2026-12-21 |
| M4-T17 | Contact | Send with empty name, email `bad`, message `short` | Three errors, nothing saved | Name, email and message errors shown; no row in `messages` | Pass | Aruuke | 2026-12-21 |
| M4-T18 | Contact + XSS | Send a message containing `<script>alert(1)</script>`, open it in Admin → Messages | Saved; shown as plain text, no alert | Row saved as typed *(DB)*; page shows the text, 0 `<script>` elements in the card | Pass | Aruuke | 2026-12-21 |
| M4-T19 | Messages | Filter "Unread", press "Mark as read" | Message leaves the Unread view, appears under Read; you stay on the Unread view | "Message marked as read.", URL stays `?show=unread`, message shown under `?show=read` | Pass | Aruuke | 2026-12-21 |
| M4-T20 | Messages | Delete the message, then send the same delete again | First: deleted. Second: "not found" | "Message deleted successfully." then "Message not found." | Pass | Aruuke | 2026-12-21 |
| M4-T21 | Dashboard | Open the dashboard as admin | Counts of new orders, unread messages, out of stock, total sales (not cancelled), "Today" line | All cards shown; totals match the database | Pass | Aruuke | 2026-12-21 |
| M4-T22 | Orders filter | Click the status cards (Pending, Cancelled) | Only orders with that status | Pending: #4, #3, #1. Cancelled: only the cancelled test order | Pass | Aruuke | 2026-12-21 |
| M4-T23 | Orders search | Search `#6`, `bakyt`, `555 000` | Order number, customer name, phone (spaces ignored) | `#6` → #6, `bakyt` → #2, `555 000` → #3 | Pass | Aruuke | 2026-12-21 |
| M4-T24 | Orders search (SQL injection) | Search `' OR 1=1 --` | No orders, no SQL error | Empty list, page works normally | Pass | Aruuke | 2026-12-21 |
| M4-T25 | Order status | Pending order #4: press "Confirm order" | Status `confirmed` | "Order #4 is now Confirmed." | Pass | Aruuke | 2026-12-21 |
| M4-T26 | Order status | Set order #4 to "Cancelled" | Status `cancelled`, product stock goes back | Flash "...cancelled and its bouquets are back in stock", product #7 stock 19 → 20 *(DB)* | Pass | Aruuke | 2026-12-21 |
| M4-T27 | Order status (tampering) | Send status `pending` for the cancelled order #4 | Refused, cannot reopen | "Order #4 is cancelled and cannot be reopened." | Pass | Aruuke | 2026-12-21 |
| M4-T28 | Order status (tampering) | Send status `shipped` (not allowed) | Refused | "Invalid order or status." | Pass | Aruuke | 2026-12-21 |
| M4-T29 | Order status | Change a status while the list is filtered (`?status=pending&q=aigul`) | You come back to the same filtered list | Redirect to `admin/orders.php?status=pending&q=aigul` | Pass | Aruuke | 2026-12-21 |
| M4-T30 | Product form | Save with empty name, no category, price `-5`, stock `abc` | Four errors, nothing saved | Name, category, price and stock errors shown | Pass | Aruuke | 2026-12-21 |
| M4-T31 | Photo upload | Upload a text file with PHP code renamed `evil.jpg` | Refused | "The photo must be a JPG, PNG or WebP image." No file saved | Pass | Aruuke | 2026-12-21 |
| M4-T32 | Photo upload | Upload a 3 MB file | Refused | "The photo must be 2 MB or smaller." | Pass | Aruuke | 2026-12-21 |
| M4-T33 | Add product + XSS | Add `TEST <b>Pink</b> Peonies` with a real PNG photo | Saved; photo stored under a random name; name shown as text | Saved as `uploads/<random>.png`; admin list and catalog show the text, 0 `<b>` elements | Pass | Aruuke | 2026-12-21 |
| M4-T34 | Edit product | Tick "Featured", change the price, save | Saved; the product appears on the home page | "Product updated successfully.", shown on the home page | Pass | Aruuke | 2026-12-21 |
| M4-T35 | Products search | Search `TEST` in the products filter | Only the matching product | 1 row | Pass | Aruuke | 2026-12-21 |
| M4-T36 | Delete product | Delete a product that is in an old order | Product and its uploaded photo deleted; the order keeps the item name and price | Deleted; photo file removed; `order_items` keeps name and price, `product_id` = NULL *(DB)* | Pass | Aruuke | 2026-12-21 |
| M4-T37 | Delete product | Send the same delete again | "Product not found." | "Product not found." | Pass | Aruuke | 2026-12-21 |
| M4-T38 | CSRF | Send an admin delete with a wrong `csrf_token` | 403, nothing deleted | 403, product still there | Pass | Aruuke | 2026-12-21 |
| M4-T39 | Phone width | Open all admin pages, Account and Contact at 375 px | No sideways scrolling; product rows become cards | Page width 356 px on a 371 px screen for all 7 pages; products shown as cards | Pass | Aruuke | 2026-12-21 |
| M4-T40 | Stems access | Open `admin/stems.php` logged out, then as a customer | Login page; then 403 | Redirected to login; 403 for the customer | Pass | Aruuke | 2026-12-21 |
| M4-T41 | Stems | Add `50` to Peony (60 in stock) | 110 in stock | "Peony: added 50, now 110 in stock." | Pass | Aruuke | 2026-12-21 |
| M4-T42 | Stems | Remove more than there is (`-111` from 110) | Refused, stock unchanged | "The new stock must be between 0 and 10000." | Pass | Aruuke | 2026-12-21 |
| M4-T43 | Stems | Enter `0`, `abc`, `10001` | Refused | "Enter a whole number..." for all three | Pass | Aruuke | 2026-12-21 |
| M4-T44 | Stems (tampering) | Send `flower_id=999`; send a wrong `csrf_token` | "Stem not found."; 403 | Both as expected | Pass | Aruuke | 2026-12-21 |
| M4-T45 | Low stock | Set Peony to 0 and Purple Orchid to 10, open the filters and the dashboard | Orchid under Low, Peony under Out, both under "Stock to check" | As expected; stock put back afterwards *(DB)* | Pass | Aruuke | 2026-12-21 |
| M4-T46 | My orders | Open orders with status pending, confirmed, delivered, cancelled | Delivery date, address, recipient and note shown; progress line matches the status, none for cancelled | As expected | Pass | Aruuke | 2026-12-21 |
| M4-T47 | Phone width | Stems, Dashboard, Products and My orders at 375 px | No sideways scrolling | Page not wider than the screen on all 4 pages | Pass | Aruuke | 2026-12-21 |

**Result: 47 of 47 passed.**

Screenshots: `docs/screenshots/m4-01-admin-dashboard.jpg` to `m4-11-admin-stems.jpg`.

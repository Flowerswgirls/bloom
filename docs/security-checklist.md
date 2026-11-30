# Bloom security checklist

Owner: Asel (M1). Tick a box only after checking the real code and testing it in the browser.
Gaps become GitHub issues with the label `security`, assigned to the file owner.

## Rules for every page

| # | Rule | How to check |
|---|------|--------------|
| 1 | Every query with user input is a prepared statement | Search the code for `->query(` and `exec(`; no variable may be glued into SQL |
| 2 | Every echo of dynamic data uses `e()` | Search for `<?= $` and `echo $` without `e(`; test with `<script>alert(1)</script>` |
| 3 | Every POST form has `csrf_field()` and the handler calls `verify_csrf()` | Remove the token in DevTools, submit: must give 403 |
| 4 | Every delete or status change is POST, never a GET link | Search for `?delete=`, `?action=` in links |
| 5 | Every protected page starts with `require_login()` or `require_admin()` | Open it logged out and as a customer |
| 6 | Every record that belongs to a user is read with `WHERE user_id = ?` | Log in as customer A, open an id of customer B: must be 403/404 |
| 7 | Passwords are stored with `password_hash` and checked with `password_verify` | Look at the `users` table |
| 8 | Prices and totals are always read from the database, never from the form | Change a price/quantity in DevTools, order: total must stay correct |
| 9 | `includes/config.php`, uploads and passwords are not in Git | `git ls-files \| findstr config` |
| 10 | Errors never show SQL, paths or passwords to visitors (`debug` is false) | Break the DB password and open a page |

## Review table (fill in during the PR reviews)

| File | Owner | Prepared stmts | e() on output | CSRF | Auth check | Ownership check | Open issues |
|------|-------|----------------|---------------|------|-----------|-----------------|-------------|
| pages/register.php | Asel | [ ] | [ ] | [ ] | n/a | n/a | |
| pages/login.php | Asel | [ ] | [ ] | [ ] | n/a | n/a | |
| pages/logout.php | Asel | n/a | [ ] | [ ] | n/a | n/a | |
| pages/catalog.php | Khojabegim | [ ] | [ ] | n/a | n/a | n/a | |
| pages/product.php | Khojabegim | [ ] | [ ] | [ ] | n/a | n/a | |
| pages/builder.php | Aitunuk | [ ] | [ ] | [ ] | [ ] | [ ] | |
| pages/cart.php | Aitunuk | [ ] | [ ] | [ ] | n/a | n/a | |
| pages/checkout.php | Aitunuk | [ ] | [ ] | [ ] | [ ] | n/a | |
| pages/order_success.php | Aitunuk | [ ] | [ ] | n/a | [ ] | [ ] | |
| pages/account.php | Aruuke | [ ] | [ ] | [ ] | [ ] | [ ] | |
| pages/orders.php | Aruuke | [ ] | [ ] | n/a | [ ] | [ ] | |
| pages/saved_bouquets.php | Aruuke | [ ] | [ ] | [ ] | [ ] | [ ] | |
| pages/contact.php | Aruuke | [ ] | [ ] | [ ] | n/a | n/a | |
| admin/products.php, product_form.php | Aruuke | [ ] | [ ] | [ ] | [ ] | n/a | |
| admin/orders.php | Aruuke | [ ] | [ ] | [ ] | [ ] | n/a | |
| admin/messages.php | Aruuke | [ ] | [ ] | [ ] | [ ] | n/a | |

## What the shared code already does (M1)

- Sessions: HttpOnly and SameSite=Lax cookie, new session id at login (`session_regenerate_id`)
- CSRF: random token per session, compared with `hash_equals`
- XSS: `e()` uses `htmlspecialchars` with `ENT_QUOTES`
- SQL injection: PDO with real prepared statements (`ATTR_EMULATE_PREPARES = false`)
- Passwords: bcrypt through `password_hash`; same error for unknown email and wrong password
- Open redirect: `?next=` only accepts plain project pages (`safe_next()`)
- Roles: `require_admin()` re-checks the role in the database
- Errors: friendly 500 page, details only in the error log
- Headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`

## Final sign-off (Sat 5 Dec)

- [ ] All ten rules checked for every file in the review table
- [ ] No open issue with the label `security`
- [ ] `debug` is `false` in the demo machine's `config.php`

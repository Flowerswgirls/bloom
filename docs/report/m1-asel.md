# M1 - Asel: architecture, database and security

*(Draft outline. Fill in on Mon 7 Dec.)*

## 1. How a request travels

Browser -> web server (Apache) -> PHP -> database (MySQL) -> PHP builds HTML -> web server -> browser.

## 2. Database

Tables, keys and relations (diagram or table). Why `order_items` stores `item_name` and `unit_price`.

## 3. Registration and login

Validation, `password_hash` / `password_verify`, sessions, `session_regenerate_id`, roles.

## 4. Security measures

Prepared statements (SQL injection), `e()` (XSS), CSRF tokens, ownership checks, safe redirects.

## 5. Error handling

Friendly 403, 404 and 500 pages; details only in the error log.

## 6. Problems and lessons learned

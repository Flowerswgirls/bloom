# M1 tests (Asel): register, login, logout, access control, errors

Fill in **Actual**, **Pass/Fail**, **Tester** and **Date** while testing (Sun 6 Dec).
Sample accounts: admin@bloom.test / Admin123!, aigul@bloom.test / Customer123!

| ID | Area | Steps | Expected | Actual | Pass/Fail | Tester | Date |
|----|------|-------|----------|--------|-----------|--------|------|
| M1-T01 | Register | Fill name, new email, valid password twice, submit | Redirect to login with a success message; user row exists in phpMyAdmin | | | | |
| M1-T02 | Register | Submit the form with all fields empty | Page stays, error list shown, nothing saved | | | | |
| M1-T03 | Register | Email `abc` (no @) | Error "valid email address" | | | | |
| M1-T04 | Register | Password `abc12` (too short) | Error about password length | | | | |
| M1-T05 | Register | Password `abcdefgh` (no number) | Error: needs a letter and a number | | | | |
| M1-T06 | Register | Password and repeat password differ | Error "passwords do not match" | | | | |
| M1-T07 | Register | Register with an email that exists (`aigul@bloom.test`) | Error "account with this email already exists" | | | | |
| M1-T08 | Register | Same as T07 but `AIGUL@Bloom.test` | Same duplicate error (email is case-insensitive) | | | | |
| M1-T09 | Register | After T01, open the `users` table | `password_hash` starts with `$2y$`, not the plain password; role is `customer` | | | | |
| M1-T10 | Register | Name `O'Brien "Mike"` | Saved and shown correctly, no SQL error | | | | |
| M1-T11 | XSS | Register with name `<script>alert(1)</script>`, log in, look at the header greeting and the flash message | Text is shown as plain text, no alert box | | | | |
| M1-T12 | Role tampering | In DevTools add a field `role=admin` to the register form and submit | Account is created as `customer` | | | | |
| M1-T13 | Login | Log in as aigul@bloom.test / Customer123! | Redirect to home, welcome message, nav shows logged-in links | | | | |
| M1-T14 | Login | Correct email, wrong password | "Incorrect email or password." | | | | |
| M1-T15 | Login | Unknown email | The same message as T14 | | | | |
| M1-T16 | Login | Empty email and password | "Incorrect email or password.", no PHP warning | | | | |
| M1-T17 | SQL injection | Email `' OR '1'='1`, password `x` | Login fails, no SQL error shown | | | | |
| M1-T18 | SQL injection | Email `admin@bloom.test' --`, any password | Login fails | | | | |
| M1-T19 | Session | Note the `PHPSESSID` cookie before and after login (DevTools -> Application) | The value changes after login | | | | |
| M1-T20 | Redirect | While logged out open `pages/orders.php` | Redirect to login with "Please log in"; after login you return to `pages/orders.php` | | | | |
| M1-T21 | Redirect | Open `pages/login.php?next=http://evil.com` and log in | Ignored: you land on the home page | | | | |
| M1-T22 | Redirect | Open `pages/login.php?next=//evil.com` and log in | Ignored: you land on the home page | | | | |
| M1-T23 | Logout | Click Log out (POST form) | Logged out message, nav shows guest links | | | | |
| M1-T24 | Logout | After logout press the browser Back button, then open `pages/account.php` | Redirect to login, no private data shown | | | | |
| M1-T25 | Logout | Open `pages/logout.php` by typing the address while logged in | Confirmation page; you stay logged in until you press the button | | | | |
| M1-T26 | Access | Logged out, open `admin/products.php` | Redirect to login | | | | |
| M1-T27 | Access | Log in as a customer, open `admin/products.php` | 403 "Access denied" page, status 403 | | | | |
| M1-T28 | Access | Log in as admin, open `admin/products.php` | Page opens | | | | |
| M1-T29 | CSRF | In DevTools delete the `csrf_token` input from the login form and submit | 403 page, nothing happens | | | | |
| M1-T30 | CSRF | Open the register form in tab A, log in again in tab B, submit tab A | Form still works or shows the friendly 403 page, never a blank page | | | | |
| M1-T31 | Errors | Open `pages/doesnotexist.php` | Apache not-found or the Bloom 404 page | | | | |
| M1-T32 | Errors | Open `pages/product.php?id=abc` (after M2 merged) | Bloom 404 page with status 404 | | | | |
| M1-T33 | Errors | Set a wrong `db_pass` in `config.php`, `debug` = false, open any page | Friendly "Something went wrong" page, no password, path or stack trace; details in the Apache error log | | | | |
| M1-T34 | Setup | Fresh clone in a new folder, follow the README | Site runs on the first try | | | | |
| M1-T35 | Setup | Import `sql/bloom.sql` twice | No errors; data is reset to the sample data | | | | |

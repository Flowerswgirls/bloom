# Bloom - flower shop

Bloom is an online flower shop built with plain PHP, MySQL, HTML and CSS (no frameworks). Customers can browse ready-made bouquets, build their own bouquet from single stems, order with cash on delivery and follow their orders. An admin manages products, orders and customer messages.

Course project, December 2026.

## Features

- Home page, catalog with search, category filter and price sort, product pages
- Bouquet builder: pick stems, save the bouquet, add it to the cart
- Session cart, checkout with validation, order creation in a database transaction
- Register, login, logout, profile, password change
- My orders and saved bouquets
- Contact form
- Admin panel: products (create, edit, delete), orders (status), messages

## Requirements

- PHP 7.4 or newer (8.x recommended)
- MySQL 5.7+ or MariaDB 10.3+ with the PDO MySQL extension (included in XAMPP and Laragon)
- XAMPP or Laragon
- Git

## Setup

### 1. Get the code

Clone the repository into the web server folder:

- XAMPP: `C:\xampp\htdocs\bloom`
- Laragon: `C:\laragon\www\bloom`

```
git clone <repository-url> bloom
```

### 2. Start the servers

- XAMPP: open the XAMPP Control Panel and start **Apache** and **MySQL**.
- Laragon: click **Start All**.

### 3. Import the database

1. Open phpMyAdmin: <http://localhost/phpmyadmin>
2. Click **Import**, choose `sql/bloom.sql`, click **Import** (or **Go**).
   The file creates the database `bloom` itself, so you do not need to create it first.

Re-importing is safe: the file drops and recreates all tables. Do this again whenever the team announces a schema change.

### 4. Create your config file

Copy `includes/config.example.php` to `includes/config.php` and check the values:

```php
'db_user'  => 'root',     // your MySQL user
'db_pass'  => '',         // your MySQL password (empty by default in XAMPP and Laragon)
'base_url' => '/bloom',   // the folder name in htdocs / www
'debug'    => true,       // true: show errors on screen while developing
```

`includes/config.php` is ignored by Git. Never commit it.

### 5. Open the site

<http://localhost/bloom/>

## Test accounts

| Role     | Email              | Password      |
|----------|--------------------|---------------|
| Admin    | admin@bloom.test   | Admin123!     |
| Customer | aigul@bloom.test   | Customer123!  |
| Customer | bakyt@bloom.test   | Customer123!  |

You can also create your own customer on the Register page.

## Folder structure

```
bloom/
├── index.php            home page
├── pages/               public and customer pages (catalog, product, builder, cart, checkout,
│                        account, orders, login, register, 403, 404, ...)
├── admin/               admin pages (products, orders, messages)
├── includes/            shared PHP: config, db, helpers, auth, error handling, header, footer
├── css/                 style.css (shared), builder.css, admin.css
├── js/                  builder.js
├── images/              logo, placeholders, uploads/ (ignored by Git)
├── sql/                 bloom.sql (tables and sample data)
├── tests/               test tables with results, one file per team member
└── docs/                contracts, security checklist, report, screenshots, slides
```

## Troubleshooting

| Problem | Fix |
|---------|-----|
| "Something went wrong" on every page | `includes/config.php` is missing or has the wrong MySQL login. Set `'debug' => true` to see the reason. |
| Links open the wrong address or 404 | `base_url` in `config.php` must match the folder name, for example `/bloom`. |
| Blank page | Set `'debug' => true` in `config.php`, or check the Apache error log. |
| Cannot log in with the test accounts | Re-import `sql/bloom.sql`. |

## Team

| Role | Member | Area |
|------|--------|------|
| M1 | Asel | Repository, database, security helpers, register / login / logout, error pages |
| M2 | Khojabegim | Layout, CSS, home, catalog, product pages |
| M3 | Aitunuk | Bouquet builder, cart, checkout, orders |
| M4 | Aruuke | Profile, my orders, saved bouquets, contact form, admin panel |

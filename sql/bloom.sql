-- ============================================================
-- Bloom flower shop - database schema and sample data
-- Owner: Asel (M1). Only Asel edits this file.
-- Import: phpMyAdmin -> Import, or:  mysql -u root < sql/bloom.sql
-- Safe to re-import: it drops and recreates every table.
--
-- Test accounts (all passwords are hashed with password_hash):
--   admin@bloom.test   / Admin123!      (role admin)
--   aigul@bloom.test   / Customer123!   (customer)
--   bakyt@bloom.test   / Customer123!   (customer)
-- ============================================================

CREATE DATABASE IF NOT EXISTS bloom
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE bloom;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS custom_bouquet_items;
DROP TABLE IF EXISTS custom_bouquets;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS flowers;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- users: customers and admins
-- ------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(60)  NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- categories: groups of ready-made bouquets
-- ------------------------------------------------------------
CREATE TABLE categories (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- products: ready-made bouquets sold in the catalog
-- image holds only a file name inside images/ (e.g. placeholder.jpg)
-- ------------------------------------------------------------
CREATE TABLE products (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED  NOT NULL,
    name        VARCHAR(120)  NOT NULL,
    description TEXT          NULL,
    price       DECIMAL(10,2) NOT NULL,
    stock       INT UNSIGNED  NOT NULL DEFAULT 0,
    image       VARCHAR(255)  NOT NULL DEFAULT 'placeholder.jpg',
    is_featured TINYINT(1)    NOT NULL DEFAULT 0,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_category (category_id),
    KEY idx_products_price (price),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_products_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- flowers: single stems for the bouquet builder
-- type groups them in the builder; palette is used by the palette filter
-- ------------------------------------------------------------
CREATE TABLE flowers (
    id      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name    VARCHAR(80)   NOT NULL,
    type    ENUM('flower','greenery','filler','wrap') NOT NULL,
    color   VARCHAR(30)   NOT NULL,
    palette ENUM('warm','cool','pastel','neutral') NOT NULL DEFAULT 'neutral',
    price   DECIMAL(10,2) NOT NULL,
    stock   INT UNSIGNED  NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_flowers_type (type),
    CONSTRAINT chk_flowers_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- custom_bouquets: bouquets a customer built and saved
-- ------------------------------------------------------------
CREATE TABLE custom_bouquets (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    name       VARCHAR(80)  NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_custom_bouquets_user (user_id),
    CONSTRAINT fk_custom_bouquets_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- custom_bouquet_items: stems and quantities inside a saved bouquet
-- ------------------------------------------------------------
CREATE TABLE custom_bouquet_items (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    custom_bouquet_id INT UNSIGNED NOT NULL,
    flower_id         INT UNSIGNED NOT NULL,
    quantity          INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bouquet_flower (custom_bouquet_id, flower_id),
    KEY idx_cbi_flower (flower_id),
    CONSTRAINT fk_cbi_bouquet FOREIGN KEY (custom_bouquet_id)
        REFERENCES custom_bouquets (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cbi_flower FOREIGN KEY (flower_id)
        REFERENCES flowers (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_cbi_quantity CHECK (quantity BETWEEN 1 AND 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- orders: one row per checkout. Payment is cash on delivery.
-- ------------------------------------------------------------
CREATE TABLE orders (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED  NOT NULL,
    customer_name VARCHAR(80)   NOT NULL,
    phone         VARCHAR(30)   NOT NULL,
    address       VARCHAR(255)  NOT NULL,
    delivery_date DATE          NOT NULL,
    note          VARCHAR(500)  NULL,
    total         DECIMAL(10,2) NOT NULL,
    status        ENUM('pending','confirmed','delivered','cancelled') NOT NULL DEFAULT 'pending',
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user (user_id),
    KEY idx_orders_status (status),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_orders_total CHECK (total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- order_items: price snapshot per line, so old orders stay correct
-- product_id and custom_bouquet_id are both nullable: a line points to
-- a product OR to a custom bouquet, and becomes NULL if that row is deleted.
-- ------------------------------------------------------------
CREATE TABLE order_items (
    id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    order_id          INT UNSIGNED  NOT NULL,
    product_id        INT UNSIGNED  NULL,
    custom_bouquet_id INT UNSIGNED  NULL,
    item_name         VARCHAR(120)  NOT NULL,
    unit_price        DECIMAL(10,2) NOT NULL,
    quantity          INT UNSIGNED  NOT NULL,
    PRIMARY KEY (id),
    KEY idx_oi_order (order_id),
    KEY idx_oi_product (product_id),
    KEY idx_oi_custom (custom_bouquet_id),
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_oi_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_oi_custom FOREIGN KEY (custom_bouquet_id)
        REFERENCES custom_bouquets (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_oi_quantity CHECK (quantity >= 1),
    CONSTRAINT chk_oi_price CHECK (unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- messages: contact form submissions (read by admin)
-- ------------------------------------------------------------
CREATE TABLE messages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(80)  NOT NULL,
    email      VARCHAR(255) NOT NULL,
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- users (ids 1..3)
INSERT INTO users (id, name, email, password_hash, role, created_at) VALUES
(1, 'Bloom Admin', 'admin@bloom.test', '$2y$10$Jk66ILESuNoQ0jksDbULYuy6Jgh1okkBdf3/LsnqodgWnfneKT0mC', 'admin',    '2026-11-20 09:00:00'),
(2, 'Aigul S.',    'aigul@bloom.test', '$2y$10$m7RHYyXeqXMhraj33EQFcON6Ob6PiTZBK/ZtP.sUGwOjwJy2m99Q2', 'customer', '2026-11-21 12:30:00'),
(3, 'Bakyt T.',    'bakyt@bloom.test', '$2y$10$m7RHYyXeqXMhraj33EQFcON6Ob6PiTZBK/ZtP.sUGwOjwJy2m99Q2', 'customer', '2026-11-22 18:10:00');

-- categories (5)
INSERT INTO categories (id, name) VALUES
(1, 'Roses'),
(2, 'Spring Flowers'),
(3, 'Mixed Bouquets'),
(4, 'Wedding'),
(5, 'Premium Gifts');

-- products (14, one of them out of stock to test the disabled button)
INSERT INTO products (id, category_id, name, description, price, stock, image, is_featured) VALUES
(1,  1, 'Classic Red Roses (12)',      'Twelve long-stem red roses wrapped in kraft paper. A timeless way to say I love you.',            45.00, 15, 'placeholder.jpg', 1),
(2,  1, 'Pink Garden Roses (15)',      'Fifteen soft pink roses with fresh eucalyptus and a satin ribbon.',                               52.00, 12, 'placeholder.jpg', 1),
(3,  1, 'White Rose Elegance (10)',    'Ten pure white roses, simple and elegant. Perfect for anniversaries and condolences.',            38.00, 20, 'placeholder.jpg', 0),
(4,  2, 'Tulip Spring Joy (15)',       'Fifteen mixed tulips in red and yellow that bring spring into any room.',                         29.00, 25, 'placeholder.jpg', 1),
(5,  2, 'Daffodil Sunshine (20)',      'Twenty bright daffodils tied with natural twine.',                                                24.00, 18, 'placeholder.jpg', 0),
(6,  2, 'Hyacinth and Tulip Mix',      'A fragrant mix of hyacinths and tulips in pastel colours.',                                       27.50, 14, 'placeholder.jpg', 0),
(7,  3, 'Wild Meadow Mix',             'A loose field-style bouquet with chamomile, lavender and seasonal flowers.',                      34.00, 14, 'placeholder.jpg', 1),
(8,  3, 'Sunset Gerbera Bouquet',      'Warm orange and yellow gerberas with green leaves and a kraft wrap.',                             31.50, 10, 'placeholder.jpg', 0),
(9,  3, 'Lavender Dreams',             'Lavender, statice and white roses in a calm purple palette.',                                     36.00,  8, 'placeholder.jpg', 0),
(10, 4, 'Bridal Peony Cascade',        'A cascading bridal bouquet of peonies and roses with trailing greenery.',                         89.00,  5, 'placeholder.jpg', 1),
(11, 4, 'White Wedding Classic',       'White roses, lilies and baby''s breath in a hand-tied bouquet.',                                  75.00,  6, 'placeholder.jpg', 0),
(12, 4, 'Bridesmaid Posy',             'A small posy of pastel roses and waxflower for the bridesmaids.',                                 28.00, 12, 'placeholder.jpg', 0),
(13, 5, 'Luxury Orchid and Rose Box',  'Purple orchids and red roses arranged in a luxury gift box.',                                    120.00,  4, 'placeholder.jpg', 1),
(14, 5, 'Grand Garden Basket',         'A large basket of seasonal flowers. Currently out of stock.',                                     98.00,  0, 'placeholder.jpg', 0);

-- flowers (28 stems: 12 flower, 5 greenery, 5 filler, 6 wrap)
INSERT INTO flowers (id, name, type, color, palette, price, stock) VALUES
(1,  'Red Rose',          'flower',   'red',    'warm',    2.50, 200),
(2,  'Pink Rose',         'flower',   'pink',   'pastel',  2.50, 180),
(3,  'White Rose',        'flower',   'white',  'neutral', 2.50, 150),
(4,  'Red Tulip',         'flower',   'red',    'warm',    1.80, 120),
(5,  'Yellow Tulip',      'flower',   'yellow', 'warm',    1.80, 120),
(6,  'Peony',             'flower',   'pink',   'pastel',  4.50,  60),
(7,  'White Lily',        'flower',   'white',  'neutral', 3.20,  80),
(8,  'Orange Gerbera',    'flower',   'orange', 'warm',    1.60, 100),
(9,  'Lavender',          'flower',   'purple', 'cool',    1.20, 150),
(10, 'Sunflower',         'flower',   'yellow', 'warm',    2.20,  70),
(11, 'Blue Hydrangea',    'flower',   'blue',   'cool',    3.80,  50),
(12, 'Purple Orchid',     'flower',   'purple', 'cool',    5.50,  40),
(13, 'Eucalyptus',        'greenery', 'green',  'neutral', 1.00, 200),
(14, 'Ruscus',            'greenery', 'green',  'neutral', 0.90, 180),
(15, 'Fern Leaf',         'greenery', 'green',  'neutral', 0.80, 150),
(16, 'Olive Branch',      'greenery', 'green',  'neutral', 1.40,  90),
(17, 'Lemon Leaf',        'greenery', 'green',  'neutral', 0.90, 120),
(18, 'Baby''s Breath',    'filler',   'white',  'neutral', 0.70, 250),
(19, 'Statice',           'filler',   'purple', 'cool',    0.80, 150),
(20, 'Waxflower',         'filler',   'pink',   'pastel',  1.10, 100),
(21, 'Aster',             'filler',   'blue',   'cool',    0.90, 120),
(22, 'Chamomile',         'filler',   'white',  'neutral', 0.60, 200),
(23, 'Kraft Paper',       'wrap',     'brown',  'neutral', 1.50, 100),
(24, 'White Tissue Paper','wrap',     'white',  'neutral', 1.00, 120),
(25, 'Pink Satin Ribbon', 'wrap',     'pink',   'pastel',  1.20, 100),
(26, 'Burlap Wrap',       'wrap',     'beige',  'neutral', 1.80,  60),
(27, 'Clear Cellophane',  'wrap',     'clear',  'neutral', 0.80, 150),
(28, 'Black Matte Wrap',  'wrap',     'black',  'neutral', 2.00,  40);

-- one saved custom bouquet owned by Aigul (user 2): 18.40 in total
INSERT INTO custom_bouquets (id, user_id, name, created_at) VALUES
(1, 2, 'My Spring Mix', '2026-11-27 16:45:00');

INSERT INTO custom_bouquet_items (custom_bouquet_id, flower_id, quantity) VALUES
(1, 1,  5),   -- 5 x Red Rose        = 12.50
(1, 13, 3),   -- 3 x Eucalyptus      =  3.00
(1, 18, 2),   -- 2 x Baby's Breath   =  1.40
(1, 23, 1);   -- 1 x Kraft Paper     =  1.50

-- two sample orders
INSERT INTO orders (id, user_id, customer_name, phone, address, delivery_date, note, total, status, created_at) VALUES
(1, 2, 'Aigul S.', '+996 555 123 456', 'Chui Ave 100, apt 12, Bishkek', '2026-12-05', 'Please call before delivery.', 63.40, 'pending',   '2026-11-28 10:15:00'),
(2, 3, 'Bakyt T.', '+996 700 987 654', 'Manas Ave 40, Bishkek',         '2026-11-30', NULL,                          62.00, 'delivered', '2026-11-26 14:05:00');

INSERT INTO order_items (order_id, product_id, custom_bouquet_id, item_name, unit_price, quantity) VALUES
(1, 1,    NULL, 'Classic Red Roses (12)', 45.00, 1),
(1, NULL, 1,    'My Spring Mix',          18.40, 1),
(2, 7,    NULL, 'Wild Meadow Mix',        34.00, 1),
(2, 12,   NULL, 'Bridesmaid Posy',        28.00, 1);

-- two contact messages
INSERT INTO messages (name, email, message, is_read, created_at) VALUES
('Madina K.', 'madina@example.com', 'Hello! Do you deliver outside Bishkek, for example to Tokmok?', 0, '2026-11-27 11:20:00'),
('Ruslan A.', 'ruslan@example.com', 'Can I order a bouquet for a wedding in March? I need about 30 posies.', 1, '2026-11-25 19:40:00');

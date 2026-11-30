CREATE DATABASE IF NOT EXISTS bloom
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE bloom;

-- 1. USERS
CREATE TABLE users (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100) NOT NULL,
	email VARCHAR(150) NOT NULL UNIQUE,
	password VARCHAR(255) NOT NULL,
	role ENUM('customer', 'admin') DEFAULT 'customer',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. CATEGORIES
CREATE TABLE categories (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100) NOT NULL UNIQUE,
	description TEXT
) ENGINE=InnoDB;

-- 3. PRODUCTS (ready-made bouquets)
CREATE TABLE products (
	id INT AUTO_INCREMENT PRIMARY KEY,
	category_id INT NOT NULL,
	name VARCHAR(150) NOT NULL,
	description TEXT,
	price DECIMAL(10,2) NOT NULL,
	stock INT NOT NULL DEFAULT 0,
	image VARCHAR(255),
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (category_id) REFERENCES categories(id),
	CHECK (price >= 0),
	CHECK (stock >= 0)
) ENGINE=InnoDB;

-- 4. FLOWERS (stems for bouquet builder)
CREATE TABLE flowers (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100) NOT NULL,
	type ENUM('flower', 'greenery', 'filler', 'wrap') NOT NULL,
	color VARCHAR(50),
	price DECIMAL(10,2) NOT NULL,
	stock INT NOT NULL DEFAULT 0,
	CHECK (price >= 0),
	CHECK (stock >= 0)
) ENGINE=InnoDB;

-- 5. CUSTOM BOUQUETS
CREATE TABLE custom_bouquets (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	name VARCHAR(150) NOT NULL,
	total_price DECIMAL(10,2) NOT NULL DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (user_id) REFERENCES users(id),
	CHECK (total_price >= 0)
) ENGINE=InnoDB;

-- 6. CUSTOM BOUQUET ITEMS
CREATE TABLE custom_bouquet_items (
	id INT AUTO_INCREMENT PRIMARY KEY,
	custom_bouquet_id INT NOT NULL,
	flower_id INT NOT NULL,
	quantity INT NOT NULL,
	FOREIGN KEY (custom_bouquet_id)
		REFERENCES custom_bouquets(id)
		ON DELETE CASCADE,
	FOREIGN KEY (flower_id) REFERENCES flowers(id),
	CHECK (quantity BETWEEN 1 AND 50)
) ENGINE=InnoDB;

-- 7. SAVED BOUQUETS
CREATE TABLE saved_bouquets (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	custom_bouquet_id INT NOT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (user_id) REFERENCES users(id),
	FOREIGN KEY (custom_bouquet_id)
		REFERENCES custom_bouquets(id)
		ON DELETE CASCADE,
	UNIQUE (user_id, custom_bouquet_id)
) ENGINE=InnoDB;

-- 8. ORDERS
CREATE TABLE orders (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	name VARCHAR(100) NOT NULL,
	phone VARCHAR(30) NOT NULL,
	address VARCHAR(255) NOT NULL,
	delivery_date DATE NOT NULL,
	note TEXT,
	status ENUM('pending', 'processing', 'delivered', 'cancelled') DEFAULT 'pending',
	total_price DECIMAL(10,2) NOT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (user_id) REFERENCES users(id),
	CHECK (total_price >= 0)
) ENGINE=InnoDB;

-- 9. ORDER ITEMS
CREATE TABLE order_items (
	id INT AUTO_INCREMENT PRIMARY KEY,
	order_id INT NOT NULL,
	product_id INT NULL,
	custom_bouquet_id INT NULL,
	item_name VARCHAR(150) NOT NULL,
	unit_price DECIMAL(10,2) NOT NULL,
	quantity INT NOT NULL,
	FOREIGN KEY (order_id)
		REFERENCES orders(id)
		ON DELETE CASCADE,
	FOREIGN KEY (product_id)
		REFERENCES products(id)
		ON DELETE SET NULL,
	FOREIGN KEY (custom_bouquet_id)
		REFERENCES custom_bouquets(id)
		ON DELETE SET NULL,
	CHECK (unit_price >= 0),
	CHECK (quantity > 0)
) ENGINE=InnoDB;

-- 10. CONTACT MESSAGES
CREATE TABLE contact_messages (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100) NOT NULL,
	email VARCHAR(150) NOT NULL,
	message TEXT NOT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

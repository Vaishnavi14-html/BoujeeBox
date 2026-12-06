CREATE DATABASE IF NOT EXISTS boujeebox
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE boujeebox;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  category VARCHAR(60) NOT NULL,
  price_cents INT UNSIGNED NOT NULL,
  image_url VARCHAR(1000) NOT NULL DEFAULT '',
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(120) NOT NULL,
  customer_email VARCHAR(254) NOT NULL,
  total_cents INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','confirmed','cancelled','fulfilled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_orders_status_created (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(160) NOT NULL,
  unit_price_cents INT UNSIGNED NOT NULL,
  quantity TINYINT UNSIGNED NOT NULL,
  line_total_cents INT UNSIGNED NOT NULL,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT chk_order_item_quantity CHECK (quantity BETWEEN 1 AND 10)
) ENGINE=InnoDB;

INSERT INTO products (id, name, description, category, price_cents, image_url, stock)
VALUES
(1, 'Silk Scrunchie Set', '3-piece set', 'Accessories', 2499, 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea', 25),
(2, 'Glossy Lip Oil', '4 shades', 'Beauty', 1899, 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace', 30),
(3, 'Velvet Hair Clips', 'Set of 5', 'Accessories', 2299, 'https://images.unsplash.com/photo-1594035910387-fea47794261f', 20),
(4, 'Satin Sleep Mask', '3 colors', 'Lifestyle', 1999, 'https://images.unsplash.com/photo-1556228453-efd6c1ff04f6', 18)
ON DUPLICATE KEY UPDATE name = VALUES(name);

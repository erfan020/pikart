CREATE DATABASE IF NOT EXISTS ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(30),
  address TEXT,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  product_name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) NOT NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  status ENUM('Pending','Processing','Shipped','Delivered') NOT NULL DEFAULT 'Pending',
  order_date DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Seed admin user
INSERT IGNORE INTO users (name, email, password, phone, address, role, created_at) VALUES
('Admin User', 'admin@example.com', '$2y$10$6NBe..I6hJzJTc4FUi5AS.uSf0OJv.Sci7.LZqR9HmF1KAOLv45/a', '1234567890', 'Admin Address', 'admin', NOW());

-- Seed categories
INSERT IGNORE INTO categories (category_name) VALUES
('Electronics'),
('Clothing'),
('Accessories'),
('Home & Living');

-- Seed products (ensure category ids match created categories)
INSERT IGNORE INTO products (category_id, product_name, description, price, stock, image) VALUES
(1, 'Wireless Headphones', 'Comfortable over-ear headphones with clear sound.', 59.99, 12, 'headphones.jpg'),
(1, 'Smartwatch', 'Fitness smartwatch with heart rate monitoring.', 79.99, 15, 'smartwatch.jpg'),
(2, 'Casual T-Shirt', 'Soft cotton t-shirt for daily wear.', 19.99, 25, 'tshirt.jpg'),
(3, 'Leather Wallet', 'Premium leather wallet with multiple compartments.', 29.99, 16, 'wallet.jpg'),
(4, 'Coffee Mug', 'Ceramic coffee mug with stylish design.', 12.99, 20, 'mug.jpg');
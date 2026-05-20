CREATE DATABASE IF NOT EXISTS `coffee_shop` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `coffee_shop`;

-- --------------------------------------------------------
-- Table Structure: USERS
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'user') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table Structure: CATEGORIES
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table Structure: PRODUCTS
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `category_id` INT NULL,
  `stock` INT NOT NULL,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table Structure: CART
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cart` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table Structure: ORDERS
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `total` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending', 'paid', 'shipped') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table Structure: ORDER_ITEMS
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Seed Data
-- --------------------------------------------------------

-- Insert Users (using pre-hashed bcrypt strings)
-- Admin123! => $2y$10$tZ2cK.2N8n3LqQ3J77e.XOh5.n7l77Gk1aE1VdCgL4dC4Kx6C6H8e
-- User123!  => $2y$10$wK1V.hF9jS8Uo.Fh29gRGeE0l8J8f3m1c7u4q9x3d6e5c5w6d4v7e
INSERT INTO `users` (`full_name`, `email`, `password`, `role`) VALUES
('Admin', 'admin@coffeeshop.com', '$2y$10$tZ2cK.2N8n3LqQ3J77e.XOh5.n7l77Gk1aE1VdCgL4dC4Kx6C6H8e', 'admin'),
('User', 'user@coffeeshop.com', '$2y$10$wK1V.hF9jS8Uo.Fh29gRGeE0l8J8f3m1c7u4q9x3d6e5c5w6d4v7e', 'user');

-- Insert Categories
INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Espresso'),
(2, 'Cappuccino'),
(3, 'Latte'),
(4, 'Desserts');

-- Insert Products
INSERT INTO `products` (`name`, `description`, `price`, `image`, `category_id`, `stock`) VALUES
('Signature Espresso', 'Rich, bold, and concentrated shot of pure energy.', 3.50, 'espresso.jpg', 1, 100),
('Creamy Cappuccino', 'Perfectly balanced espresso with steamed milk and airy foam.', 4.50, 'cappuccino.jpg', 2, 80),
('Caffe Latte', 'Smooth espresso with a generous pour of steamed milk.', 4.75, 'latte.jpg', 3, 90),
('Chocolate Mocha', 'A decadent blend of espresso, dark chocolate, and milk.', 5.25, 'mocha.jpg', 3, 60);

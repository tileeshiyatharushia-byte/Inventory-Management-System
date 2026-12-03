-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 03, 2026 at 05:39 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `inventory_management_db`
--
CREATE DATABASE IF NOT EXISTS `inventory_management_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `inventory_management_db`;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, '	Electronics', 'Electronic products', '2026-11-24 08:46:07'),
(2, 'Office Supplies', '	Office related products', '2026-11-24 08:46:07'),
(3, 'Stationery', 'Writing and paper products', '2026-11-24 08:46:53'),
(6, 'Accessories', 'Other accessories', '2026-12-03 07:58:06');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `customer_name`, `phone`, `email`, `address`, `created_at`) VALUES
(2, 'John Perera', '0771234567', 'john@gmail.com', 'Colombo', '2026-11-26 07:17:20');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 'Test Notification', 'This is a database test notification.', 0, '2026-11-27 15:29:16'),
(2, 1, 'PHP Test Notification', 'This notification was created using PHP.', 0, '2026-11-27 15:34:16'),
(3, 2, 'New Order Created', 'Order #8 has been created successfully.', 1, '2026-11-28 05:23:14'),
(4, 2, 'New Order Created', 'Order #9 has been created successfully.', 0, '2026-11-28 06:48:59'),
(5, 2, 'Order Cancelled', 'Order #9 has been cancelled.', 0, '2026-11-28 07:00:50'),
(6, 2, 'New Order Created', 'Order #10 has been created successfully.', 0, '2026-11-28 07:31:46'),
(7, 1, 'New Order Created', 'Order #11 has been created successfully.', 0, '2026-11-28 07:40:55'),
(8, 1, 'Low Stock Alert', 'Test Mouse stock is low. Available quantity: 4.', 1, '2026-11-28 14:46:45');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `customer_id`, `user_id`, `order_date`, `total_amount`, `status`, `notes`) VALUES
(1, 2, 1, '2026-11-26 07:23:00', 4000.00, 'cancelled', 'sold'),
(2, 2, 1, '2026-11-26 07:23:18', 2000.00, 'cancelled', 'First test order'),
(3, 2, 1, '2026-11-26 14:52:31', 2000.00, 'cancelled', 'sold'),
(4, 2, 1, '2026-11-26 14:57:21', 4000.00, 'completed', 'sold'),
(5, 2, 1, '2026-11-27 14:20:24', 2000.00, 'cancelled', 'sold'),
(6, 2, 1, '2026-11-27 15:14:56', 2000.00, 'cancelled', 'sold'),
(7, 2, 1, '2026-11-27 15:19:02', 2000.00, 'cancelled', 'solddd'),
(8, 2, 2, '2026-11-28 05:23:14', 2000.00, 'cancelled', 'sold'),
(9, 2, 2, '2026-11-28 06:48:59', 2000.00, 'cancelled', 'solddddd'),
(10, 2, 2, '2026-11-28 07:31:46', 12000.00, 'pending', 'sold'),
(11, 2, 1, '2026-11-28 07:40:55', 2000.00, 'processing', 'stock out');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 2, 2, 2000.00, 4000.00),
(2, 2, 2, 1, 2000.00, 2000.00),
(3, 3, 2, 1, 2000.00, 2000.00),
(4, 4, 2, 2, 2000.00, 4000.00),
(5, 5, 2, 1, 2000.00, 2000.00),
(6, 6, 2, 1, 2000.00, 2000.00),
(7, 7, 2, 1, 2000.00, 2000.00),
(8, 8, 2, 1, 2000.00, 2000.00),
(9, 9, 2, 1, 2000.00, 2000.00),
(10, 10, 2, 6, 2000.00, 12000.00),
(11, 11, 2, 1, 2000.00, 2000.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `purchase_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `low_stock_threshold` int(10) UNSIGNED NOT NULL DEFAULT 5,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `product_name`, `sku`, `category_id`, `supplier_id`, `description`, `purchase_price`, `selling_price`, `quantity`, `low_stock_threshold`, `image`, `created_at`, `updated_at`) VALUES
(2, 'Test Mouse', 'TEST-MOUSE-001', NULL, 1, 'Wireless computer mouse', 1500.00, 2000.00, 4, 5, NULL, '2026-11-26 06:03:34', '2026-11-28 15:19:40'),
(9, 'Wireless Keyboard pro', 'TEST-KEYBOARD-001', NULL, 1, 'Wireless computer keyboard', 2500.00, 3500.00, 10, 5, NULL, '2026-12-03 07:56:36', '2026-12-03 07:57:01');

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
CREATE TABLE `stock_movements` (
  `movement_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `movement_type` enum('stock_in','stock_out','adjustment') NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`movement_id`, `product_id`, `user_id`, `movement_type`, `quantity`, `reference_type`, `reference_id`, `note`, `created_at`) VALUES
(1, 2, 1, 'stock_in', 10, NULL, NULL, 'New stock received', '2026-11-26 06:04:05'),
(2, 2, 1, 'stock_out', 5, NULL, NULL, 'Sold product', '2026-11-26 06:35:53'),
(3, 2, 1, 'stock_in', 1, NULL, NULL, 'Order #2 cancelled', '2026-11-26 14:39:29'),
(4, 2, 1, 'stock_in', 1, NULL, NULL, 'Order #5 cancelled', '2026-11-27 15:14:24'),
(5, 2, 2, 'stock_in', 1, NULL, NULL, 'Order #7 cancelled', '2026-11-28 05:22:39'),
(6, 2, 2, 'stock_in', 1, NULL, NULL, 'Order #8 cancelled', '2026-11-28 06:48:13'),
(7, 2, 2, 'stock_in', 1, NULL, NULL, 'Order #6 cancelled', '2026-11-28 06:48:19'),
(8, 2, 2, 'stock_in', 1, NULL, NULL, 'Order #3 cancelled', '2026-11-28 06:48:26'),
(9, 2, 2, 'stock_in', 1, NULL, NULL, 'Order #9 cancelled', '2026-11-28 07:00:50'),
(10, 2, 1, 'stock_out', 6, NULL, NULL, 'sold', '2026-11-28 14:46:45'),
(11, 2, 1, 'stock_out', 1, NULL, NULL, 'sold', '2026-11-28 15:19:24'),
(12, 2, 1, 'stock_in', 1, NULL, NULL, 'sold', '2026-11-28 15:19:40');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `supplier_id` int(11) NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`supplier_id`, `supplier_name`, `contact_person`, `phone`, `email`, `address`, `created_at`) VALUES
(1, 'ABC Suppliers', '	John Silva', '0771234567', '	abc@gmail.com', 'Colombo', '2026-11-24 14:30:14'),
(2, 'XYZ Traders', 'Nimal Perera', '0711234567', 'xyz@gmail.com', 'Kandy', '2026-11-24 14:30:14'),
(3, 'Global Distributors', 'Amal Fernando', '	0761234567', 'global@gmail.com', 'Galle', '2026-11-24 14:31:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Tharushi Tileeshiya', 'Tileeshiya', 'tileeshiyatharushia@gmail.com', '$2y$10$5nTaecfYdKxBbBcS5.PxH.ShcviUYPt0hkfS.dRadGv4Le1Hwb68e', 'admin', '2026-11-24 06:52:40'),
(2, 'Sadev Mihiranga', 'Sadev', 'sadevmihiranga5@gmail.com', '$2y$10$pXBOruYPkOKV6.WxCLeDoerYf6uQY/ALTPWtJK5Z8yk9LVnE1aMk.', 'staff', '2026-11-24 07:29:09'),
(3, 'Isum Binath', 'Isum', 'isumbamunusinghe@gmail.com', '$2y$10$A1ycrmB6pegqbj41SZeIku.shVe856hNd2yn521A7Uje6ezJLQMDC', 'staff', '2026-12-03 08:03:17'),
(4, 'Trilakshi Tanisha', 'Tanisha', 'trilakshitanisha@gmail.com', '$2y$10$b.BxWTUz/uhH10LRkASXh.hy1vQ/YFI0xuBS/weoYJil/4ruCDjVm', 'staff', '2026-12-03 08:50:21'),
(5, 'Sadev Mihi', 'Mihiranga', 'sadevmihi@gmail.com', '$2y$10$9e2il5NixwdS/mJIMhQH5u.XAAkKjqBCrWP4mgRpgyQsLLsXbBz/q', 'admin', '2026-12-03 09:11:35'),
(6, 'Thenujaya Bamunusinghe', 'Thenujaya', 'thenujayabamuusinghe@gmail.com', '$2y$10$OO5FbMMK/El2JrskMEhCDe4LS.Th/B4iVs8RgW.24xRKKjFB82.Jy', 'admin', '2026-12-03 09:26:50'),
(7, 'Binath Bamunusinghe', 'Binath', 'binathbamunusinghe@gmail.com', '$2y$10$hi2cB96fPVRa0quaG8U6p.FYBx.J3vh7GXFBQ6xHIKkmQbLOh2c6q', 'staff', '2026-12-03 09:28:50');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`movement_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `movement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

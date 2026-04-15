-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 15, 2026 at 09:01 AM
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
-- Database: `fryday`
--

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `id_ingredient` int(11) NOT NULL,
  `nama_bahan` varchar(100) NOT NULL,
  `category` enum('Potato','Topping','Sauce','Packaging','Other') NOT NULL,
  `stok` float DEFAULT 0,
  `satuan` varchar(20) DEFAULT NULL,
  `unit_cost` decimal(10,2) DEFAULT NULL,
  `minStock` float DEFAULT 500,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`id_ingredient`, `nama_bahan`, `category`, `stok`, `satuan`, `unit_cost`, `minStock`, `updated_at`) VALUES
(1, 'Frozen Fries Idaho', 'Potato', 10000, 'gr', 32.00, 2000, '2026-04-14 20:26:44'),
(2, 'Dada Ayam Filet', 'Topping', 5000, 'gr', 70.00, 1000, '2026-04-14 20:26:44'),
(3, 'Sauce BBQ MyTaste', 'Sauce', 2000, 'ml', 42.00, 500, '2026-04-14 20:26:44'),
(4, 'Tray Food Grade', 'Packaging', 500, 'pcs', 300.00, 50, '2026-04-14 20:26:44'),
(5, 'Saus Keju Premium', 'Sauce', 2000, 'ml', 85.00, 500, '2026-04-14 20:26:44'),
(6, 'Daging Sapi Cincang', 'Topping', 3000, 'gr', 120.00, 500, '2026-04-14 20:27:02'),
(7, 'Bubuk Cabai (Spicy)', 'Topping', 1000, 'gr', 30.00, 200, '2026-04-14 20:26:44'),
(8, 'Garam & Garlic Powder', 'Topping', 1000, 'gr', 15.00, 200, '2026-04-14 20:26:44'),
(9, 'Paper Bag Fryday', 'Packaging', 500, 'pcs', 600.00, 100, '2026-04-14 20:26:44'),
(10, 'Garpu Plastik', 'Packaging', 500, 'pcs', 200.00, 100, '2026-04-14 20:26:44'),
(11, 'Coca-Cola (Can 330ml)', 'Other', 100, 'pcs', 4500.00, 24, '2026-04-14 20:27:09'),
(12, 'Air Mineral (600ml)', 'Other', 120, 'pcs', 2500.00, 24, '2026-04-14 20:27:14'),
(13, 'Sirup Lemon / Teh', 'Other', 2000, 'ml', 50.00, 500, '2026-04-14 20:27:19'),
(14, 'Gula Cair (Fructose)', 'Other', 5000, 'ml', 20.00, 1000, '2026-04-14 20:27:23'),
(15, 'Es Batu (Kristal)', 'Other', 20000, 'gr', 5.00, 5000, '2026-04-14 20:27:27'),
(16, 'Konsentrat Orange', 'Other', 2000, 'ml', 60.00, 500, '2026-04-14 20:27:33'),
(17, 'Cup + Lid (Minuman)', 'Packaging', 500, 'pcs', 800.00, 100, '2026-04-14 20:26:44'),
(18, 'Sedotan (Straw)', 'Packaging', 500, 'pcs', 100.00, 50, '2026-04-14 20:26:44'),
(19, 'Bawang Bombay', 'Other', 3000, 'gr', 20.00, 500, '2026-04-14 20:27:37'),
(20, 'Keju Mozzarella', 'Other', 2000, 'gr', 150.00, 300, '2026-04-14 20:27:41');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id_order` varchar(50) NOT NULL,
  `customer_name` varchar(255) DEFAULT 'Pelanggan Umum',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_price` decimal(10,2) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `order_type` varchar(50) DEFAULT 'On-the-spot',
  `payment_method` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id_order`, `customer_name`, `created_at`, `total_price`, `status`, `order_type`, `payment_method`) VALUES
('TRX-20260414-5792', 'Pelanggan Umum', '2026-04-14 19:57:23', 45000.00, 'Delivered', 'On-the-spot', 'Cash'),
('TRX-20260414-7050', 'Pelanggan Umum', '2026-04-14 19:57:47', 625000.00, 'Delivered', 'On-the-spot', 'Cash'),
('TRX-20260415-2046', 'Pelanggan Umum', '2026-04-14 19:41:55', 90000.00, 'Delivered', 'On-the-spot', 'Cash'),
('TRX-20260415-2735', 'Pelanggan Umum', '2026-04-14 19:45:32', 25000.00, 'Delivered', 'On-the-spot', 'Cash'),
('TRX-20260415-3109', 'Pelanggan Umum', '2026-04-14 19:39:19', 20000.00, 'Delivered', 'On-the-spot', 'Cash'),
('TRX-20260415-6362', 'Pelanggan Umum', '2026-04-14 19:38:38', 20000.00, 'Delivered', 'On-the-spot', 'Cash');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id_item` int(11) NOT NULL,
  `id_order` varchar(50) NOT NULL,
  `id_product` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id_item`, `id_order`, `id_product`, `qty`, `price`, `subtotal`) VALUES
(1, 'TRX-20260415-2735', 6, 1, 25000.00, NULL),
(2, 'TRX-20260414-5792', 1, 1, 20000.00, NULL),
(3, 'TRX-20260414-5792', 6, 1, 25000.00, NULL),
(4, 'TRX-20260414-7050', 1, 20, 20000.00, NULL),
(5, 'TRX-20260414-7050', 6, 9, 25000.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id_product` int(11) NOT NULL,
  `namaProduct` varchar(100) NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `kategori_menu` enum('Classic','Specialty','Frozen-Kit') NOT NULL,
  `stok` int(11) DEFAULT 0,
  `min_stok` int(11) DEFAULT 0,
  `minStock` int(11) DEFAULT 5,
  `status_item` enum('Available','Sold Out') DEFAULT 'Available',
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id_product`, `namaProduct`, `harga`, `kategori_menu`, `stok`, `min_stok`, `minStock`, `status_item`, `foto`) VALUES
(1, 'Prawn Fried', 30000.00, 'Classic', 0, 0, 0, 'Sold Out', NULL),
(6, 'Loaded Fries', 25000.00, 'Specialty', 0, 0, 5, 'Available', 'menu_1776193685.jpeg'),
(7, 'Ice Tea', 10000.00, 'Classic', 0, 0, 5, 'Available', 'menu_1776197220.jpeg'),
(8, 'Coca Cola', 10000.00, 'Classic', 0, 0, 5, 'Available', 'menu_1776198060.jpg'),
(9, 'Air Mineral', 7000.00, 'Classic', 0, 0, 5, 'Available', 'menu_1776198082.jpg'),
(10, 'Orange Juice', 15000.00, 'Classic', 0, 0, 5, 'Available', 'menu_1776198112.jpg'),
(11, 'Chicken Wings', 20000.00, 'Specialty', 0, 0, 5, 'Available', 'menu_1776198137.jpg'),
(12, 'Onion Rings', 15000.00, 'Classic', 0, 0, 5, 'Available', 'menu_1776198159.jpg'),
(13, 'Fryday Combo Platter', 65000.00, 'Specialty', 0, 0, 5, 'Available', 'menu_1776198186.jpg'),
(14, 'Baked Mozzarella Potato ', 25000.00, 'Specialty', 0, 0, 5, 'Available', 'menu_1776198227.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `recipes`
--

CREATE TABLE `recipes` (
  `id_recipe` int(11) NOT NULL,
  `id_product` int(11) DEFAULT NULL,
  `id_ingredient` int(11) DEFAULT NULL,
  `quantity_needed` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `recipes`
--

INSERT INTO `recipes` (`id_recipe`, `id_product`, `id_ingredient`, `quantity_needed`) VALUES
(1, 6, 1, 150),
(2, 6, 8, 5),
(3, 6, 4, 1),
(4, 7, 13, 20),
(5, 7, 14, 20),
(6, 7, 15, 150),
(7, 7, 17, 1),
(8, 7, 18, 1),
(9, 8, 11, 1),
(10, 8, 15, 100),
(11, 8, 18, 1),
(12, 9, 12, 1),
(13, 10, 16, 50),
(14, 10, 14, 15),
(15, 10, 15, 150),
(16, 10, 17, 1),
(17, 10, 18, 1),
(18, 11, 2, 200),
(19, 11, 3, 30),
(20, 11, 4, 1),
(21, 12, 19, 150),
(22, 12, 8, 10),
(23, 12, 4, 1),
(24, 13, 1, 100),
(25, 13, 2, 100),
(26, 13, 19, 50),
(27, 13, 4, 1),
(28, 14, 1, 150),
(29, 14, 20, 50),
(30, 14, 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) DEFAULT NULL,
  `role` enum('Admin','Kasir','Dapur') DEFAULT 'Admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `nama_lengkap`, `role`) VALUES
(1, 'admin', '12345', 'Admin System', 'Admin');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD PRIMARY KEY (`id_ingredient`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id_order`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id_item`),
  ADD KEY `id_product` (`id_product`),
  ADD KEY `order_items_ibfk_1` (`id_order`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id_product`);

--
-- Indexes for table `recipes`
--
ALTER TABLE `recipes`
  ADD PRIMARY KEY (`id_recipe`),
  ADD KEY `id_product` (`id_product`),
  ADD KEY `id_ingredient` (`id_ingredient`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `id_ingredient` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id_product` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `recipes`
--
ALTER TABLE `recipes`
  MODIFY `id_recipe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`id_order`) REFERENCES `orders` (`id_order`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`id_product`) REFERENCES `products` (`id_product`);

--
-- Constraints for table `recipes`
--
ALTER TABLE `recipes`
  ADD CONSTRAINT `recipes_ibfk_1` FOREIGN KEY (`id_product`) REFERENCES `products` (`id_product`),
  ADD CONSTRAINT `recipes_ibfk_2` FOREIGN KEY (`id_ingredient`) REFERENCES `ingredients` (`id_ingredient`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

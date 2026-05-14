-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for grosir_sembako
CREATE DATABASE IF NOT EXISTS `grosir_sembako` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `grosir_sembako`;

-- Dumping structure for table grosir_sembako.products
CREATE TABLE IF NOT EXISTS `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `barcode` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `unit` varchar(20) DEFAULT 'pcs',
  `purchase_price` decimal(15,2) DEFAULT '0.00',
  `selling_price` decimal(15,2) DEFAULT '0.00',
  `stock` int DEFAULT '0',
  `min_stock` int DEFAULT '10',
  `entry_date` date DEFAULT NULL COMMENT 'Tanggal produk masuk gudang (untuk FIFO)',
  `shelf_life_days` int DEFAULT NULL COMMENT 'Lama simpan produk di gudang (hari)',
  `expired_date` date DEFAULT NULL COMMENT 'Tanggal expired produk',
  `expiry_date` date DEFAULT NULL COMMENT 'Tanggal kadaluarsa produk di gudang',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `barcode` (`barcode`),
  KEY `idx_products_barcode` (`barcode`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.products: ~2 rows (approximately)
INSERT INTO `products` (`id`, `barcode`, `name`, `category`, `unit`, `purchase_price`, `selling_price`, `stock`, `min_stock`, `entry_date`, `shelf_life_days`, `expired_date`, `expiry_date`, `created_by`, `created_at`, `updated_at`) VALUES
	(6, '324322353253', 'popok', 'Lainnya', 'pcs', 2000.00, 8000.00, 74, 10, '2026-03-19', 2, '2026-03-21', '2026-03-11', 'admin', '2025-12-24 15:02:31', '2026-04-30 02:13:15'),
	(9, '8992946522192', 'shinzu\'i', 'Lainnya', 'pcs', 10000.00, 15000.00, 23, 10, '2026-03-19', 365, '2027-03-19', '2026-03-11', 'admin', '2025-12-26 12:30:26', '2026-03-19 02:40:13'),
	(10, '57575656', 'Aqua Botol 600ml', 'Minuman', 'pcs', 2000.00, 3000.00, 19, 10, '2026-03-19', 13, '2026-04-01', NULL, 'admin', '2026-03-19 04:41:25', '2026-03-19 05:50:01'),
	(11, '1112', 'beras 1 kg', 'Bahan Pokok', 'kg', 10000.00, 10500.00, 30, 10, '2026-05-01', 10, '2026-05-11', NULL, 'admin', '2026-05-01 04:06:44', '2026-05-01 04:06:44'),
	(12, '8998866108102', 'posh', 'Bahan Pokok', 'botol', 10000.00, 12000.00, 25, 10, '2026-05-03', 93, '2026-08-04', NULL, 'admin', '2026-05-03 12:44:10', '2026-05-03 13:40:43');

-- Dumping structure for table grosir_sembako.sales
CREATE TABLE IF NOT EXISTS `sales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) NOT NULL,
  `sale_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `customer_name` varchar(100) DEFAULT 'Umum',
  `payment_method` varchar(20) DEFAULT 'cash',
  `total_amount` decimal(15,2) DEFAULT '0.00',
  `cashier_id` int DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `idx_sales_invoice` (`invoice_number`),
  KEY `idx_sales_cashier` (`cashier_id`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.sales: ~36 rows (approximately)
INSERT INTO `sales` (`id`, `invoice_number`, `sale_date`, `customer_name`, `payment_method`, `total_amount`, `cashier_id`, `notes`, `created_at`) VALUES
	(1, 'INV-20231201-0001', '2025-12-24 21:59:48', 'Budi Santoso', 'cash', 23500.00, 3, NULL, '2025-12-24 14:59:48'),
	(2, 'INV-20231201-0002', '2025-12-24 21:59:48', 'Sari Wijaya', 'transfer', 42500.00, 3, NULL, '2025-12-24 14:59:48'),
	(3, 'INV-20251225-8976', '2025-12-25 07:37:13', 'tono', 'cash', 3000.00, NULL, NULL, '2025-12-25 00:37:13'),
	(4, 'INV-20251225-3654', '2025-12-25 07:41:37', 'yuyu', 'cash', 27000.00, 1, NULL, '2025-12-25 00:41:37'),
	(5, 'INV-20251226-2733', '2025-12-26 19:33:50', 'tono', 'cash', 23000.00, 1, NULL, '2025-12-26 12:33:50'),
	(6, 'INV-20251226-8663', '2025-12-26 19:43:45', 'rere', 'transfer', 8000.00, 1, NULL, '2025-12-26 12:43:45'),
	(7, 'INV-20251226-9755', '2025-12-26 20:05:53', 'oom', 'cash', 240000.00, 1, NULL, '2025-12-26 13:05:53'),
	(8, 'INV-20251228-4330', '2025-12-28 14:43:18', 'anton', 'cash', 320000.00, 1, NULL, '2025-12-28 07:43:18'),
	(9, 'INV-20251230-8417', '2025-12-30 11:44:26', 'poki', 'cash', 24000.00, 1, NULL, '2025-12-30 04:44:26'),
	(10, 'INV-20251230-7419', '2025-12-30 11:52:00', 'Umum', 'cash', 40000.00, 1, NULL, '2025-12-30 04:52:00'),
	(11, 'INV-20251230-4334', '2025-12-30 11:56:00', 'Umum', 'cash', 32000.00, 1, NULL, '2025-12-30 04:56:00'),
	(12, 'INV-20251230-7809', '2025-12-30 11:57:15', 'Umum', 'cash', 40000.00, 1, NULL, '2025-12-30 04:57:15'),
	(13, 'INV-20251230-6412', '2025-12-30 12:02:18', 'Umum', 'cash', 40000.00, 1, NULL, '2025-12-30 05:02:18'),
	(14, 'INV-20251230-1040', '2025-12-30 12:06:18', 'Umum', 'cash', 300000.00, 1, NULL, '2025-12-30 05:06:18'),
	(15, 'INV-20251230-8817', '2025-12-30 12:21:14', 'Umum', 'cash', 300000.00, 1, NULL, '2025-12-30 05:21:14'),
	(16, 'INV-20251230-2052', '2025-12-30 12:25:16', 'Umum', 'cash', 300000.00, 1, NULL, '2025-12-30 05:25:16'),
	(17, 'INV-20251230-5415', '2025-12-30 12:36:58', 'Umum', 'cash', 300000.00, 1, NULL, '2025-12-30 05:36:58'),
	(18, 'INV-20251230-2998', '2025-12-30 12:43:34', 'Umum', 'cash', 300000.00, 1, NULL, '2025-12-30 05:43:34'),
	(19, 'INV-20251230-5562', '2025-12-30 18:51:58', 'Umum', 'cash', 300000.00, 1, NULL, '2025-12-30 11:51:58'),
	(20, 'INV-20251230-1169', '2025-12-30 19:12:45', 'Umum', 'cash', 150000.00, 1, NULL, '2025-12-30 12:12:45'),
	(21, 'INV-20251230-6981', '2025-12-30 19:20:01', 'Umum', 'cash', 150000.00, 1, NULL, '2025-12-30 12:20:01'),
	(22, 'INV-20251230-6874', '2025-12-30 19:24:13', 'Umum', 'cash', 150000.00, 1, NULL, '2025-12-30 12:24:13'),
	(23, 'INV-20251230-6806', '2025-12-30 19:28:13', 'Umum', 'cash', 150000.00, 1, NULL, '2025-12-30 12:28:13'),
	(24, 'INV-20251230-0257', '2025-12-30 19:38:39', 'Umum', 'cash', 80000.00, 1, NULL, '2025-12-30 12:38:39'),
	(25, 'INV-20251230-9610', '2025-12-30 19:44:58', 'Umum', 'cash', 150000.00, 1, NULL, '2025-12-30 12:44:58'),
	(26, 'INV-20260104-3412', '2026-01-04 19:05:22', 'Umum', 'cash', 80000.00, 1, NULL, '2026-01-04 12:05:22'),
	(27, 'INV-20260104-7343', '2026-01-04 19:15:06', 'Umum', 'cash', 150000.00, 1, NULL, '2026-01-04 12:15:06'),
	(28, 'INV-20260104-7603', '2026-01-04 19:31:55', 'Umum', 'cash', 315000.00, 1, NULL, '2026-01-04 12:31:55'),
	(29, 'INV-20260104-2177', '2026-01-04 19:45:02', 'Umum', 'cash', 150000.00, 1, NULL, '2026-01-04 12:45:02'),
	(30, 'INV-20260104-3133', '2026-01-04 20:18:58', 'Umum', 'cash', 150000.00, 1, NULL, '2026-01-04 13:18:58'),
	(31, 'INV-20260104-1315', '2026-01-04 20:35:57', 'Umum', 'cash', 300000.00, 1, NULL, '2026-01-04 13:35:57'),
	(32, 'INV-20260104-6765', '2026-01-04 20:36:48', 'Umum', 'cash', 150000.00, 1, NULL, '2026-01-04 13:36:48'),
	(33, 'INV-20260104-9846', '2026-01-04 22:43:38', 'Umum', 'cash', 150000.00, 1, NULL, '2026-01-04 15:43:38'),
	(36, 'INV-20260104-9251', '2026-01-04 23:00:19', 'Umum', 'cash', 300000.00, 1, NULL, '2026-01-04 16:00:19'),
	(38, 'INV-20260104-9907', '2026-01-04 23:22:51', 'Umum', 'cash', 300000.00, 1, NULL, '2026-01-04 16:22:51'),
	(39, 'INV-20260104-7364', '2026-01-05 00:15:09', 'Umum', 'cash', 150000.00, 1, NULL, '2026-01-04 17:15:09'),
	(40, 'INV-20260106-0780', '2026-01-06 21:23:21', 'Umum', 'cash', 150000.00, 1, NULL, '2026-01-06 14:23:21'),
	(41, 'INV-20260319-6717', '2026-03-19 11:42:21', 'Umum', 'cash', 75000.00, 1, NULL, '2026-03-19 04:42:21'),
	(42, 'INV-20260319-8563', '2026-03-19 11:45:13', 'Umum', 'cash', 15000.00, 1, NULL, '2026-03-19 04:45:13'),
	(43, 'INV-20260319-4697', '2026-03-19 11:46:31', 'Umum', 'cash', 21000.00, 1, NULL, '2026-03-19 04:46:31'),
	(44, 'INV-20260319-1027', '2026-03-19 11:47:26', 'Umum', 'cash', 24000.00, 1, NULL, '2026-03-19 04:47:26'),
	(45, 'INV-20260319-8924', '2026-03-19 12:50:01', 'Umum', 'cash', 3000.00, 1, NULL, '2026-03-19 05:50:01'),
	(46, 'INV-20260430-2510', '2026-04-30 09:13:14', 'Umum', 'cash', 8000.00, 1, NULL, '2026-04-30 02:13:14'),
	(47, 'INV-20260503-1400', '2026-05-03 20:13:31', 'Umum', 'cash', 12000.00, 1, NULL, '2026-05-03 13:13:31'),
	(48, 'INV-20260503-8092', '2026-05-03 20:25:59', 'Umum', 'cash', 12000.00, 1, NULL, '2026-05-03 13:25:59'),
	(49, 'INV-20260503-1885', '2026-05-03 20:28:12', 'Umum', 'cash', 12000.00, 1, NULL, '2026-05-03 13:28:12'),
	(50, 'INV-20260503-6312', '2026-05-03 20:36:40', 'Umum', 'cash', 12000.00, 1, NULL, '2026-05-03 13:36:40'),
	(51, 'INV-20260503-5816', '2026-05-03 20:40:43', 'Umum', 'cash', 12000.00, 1, NULL, '2026-05-03 13:40:43');

-- Dumping structure for table grosir_sembako.sale_details
CREATE TABLE IF NOT EXISTS `sale_details` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sale_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int DEFAULT '1',
  `price` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.sale_details: ~37 rows (approximately)
INSERT INTO `sale_details` (`id`, `sale_id`, `product_id`, `quantity`, `price`, `subtotal`, `created_at`) VALUES
	(1, 1, 1, 5, 3500.00, 17500.00, '2025-12-24 14:59:49'),
	(2, 1, 2, 2, 3000.00, 6000.00, '2025-12-24 14:59:49'),
	(3, 2, 3, 1, 32000.00, 32000.00, '2025-12-24 14:59:49'),
	(4, 2, 5, 3, 3500.00, 10500.00, '2025-12-24 14:59:49'),
	(5, 3, 2, 1, 3000.00, 3000.00, '2025-12-25 00:37:13'),
	(6, 4, 2, 9, 3000.00, 27000.00, '2025-12-25 00:41:37'),
	(7, 5, 6, 1, 8000.00, 8000.00, '2025-12-26 12:33:50'),
	(8, 5, 9, 1, 15000.00, 15000.00, '2025-12-26 12:33:50'),
	(9, 6, 6, 1, 8000.00, 8000.00, '2025-12-26 12:43:45'),
	(10, 7, 6, 30, 8000.00, 240000.00, '2025-12-26 13:05:53'),
	(11, 8, 6, 40, 8000.00, 320000.00, '2025-12-28 07:43:18'),
	(12, 9, 6, 3, 8000.00, 24000.00, '2025-12-30 04:44:27'),
	(13, 10, 6, 5, 8000.00, 40000.00, '2025-12-30 04:52:00'),
	(14, 11, 6, 4, 8000.00, 32000.00, '2025-12-30 04:56:00'),
	(15, 12, 6, 5, 8000.00, 40000.00, '2025-12-30 04:57:15'),
	(16, 13, 6, 5, 8000.00, 40000.00, '2025-12-30 05:02:18'),
	(17, 14, 8, 10, 30000.00, 300000.00, '2025-12-30 05:06:18'),
	(18, 15, 8, 10, 30000.00, 300000.00, '2025-12-30 05:21:14'),
	(19, 16, 8, 10, 30000.00, 300000.00, '2025-12-30 05:25:16'),
	(20, 17, 8, 10, 30000.00, 300000.00, '2025-12-30 05:36:58'),
	(21, 18, 8, 10, 30000.00, 300000.00, '2025-12-30 05:43:34'),
	(22, 19, 8, 10, 30000.00, 300000.00, '2025-12-30 11:51:58'),
	(23, 20, 9, 10, 15000.00, 150000.00, '2025-12-30 12:12:45'),
	(24, 21, 9, 10, 15000.00, 150000.00, '2025-12-30 12:20:01'),
	(25, 22, 9, 10, 15000.00, 150000.00, '2025-12-30 12:24:13'),
	(26, 23, 9, 10, 15000.00, 150000.00, '2025-12-30 12:28:13'),
	(27, 24, 6, 10, 8000.00, 80000.00, '2025-12-30 12:38:39'),
	(28, 25, 9, 10, 15000.00, 150000.00, '2025-12-30 12:44:58'),
	(29, 26, 6, 10, 8000.00, 80000.00, '2026-01-04 12:05:22'),
	(30, 27, 9, 10, 15000.00, 150000.00, '2026-01-04 12:15:06'),
	(31, 28, 9, 21, 15000.00, 315000.00, '2026-01-04 12:31:55'),
	(32, 29, 9, 10, 15000.00, 150000.00, '2026-01-04 12:45:02'),
	(33, 30, 9, 10, 15000.00, 150000.00, '2026-01-04 13:18:58'),
	(34, 31, 8, 10, 30000.00, 300000.00, '2026-01-04 13:35:57'),
	(35, 32, 9, 10, 15000.00, 150000.00, '2026-01-04 13:36:48'),
	(36, 33, 9, 10, 15000.00, 150000.00, '2026-01-04 15:43:38'),
	(39, 36, 8, 10, 30000.00, 300000.00, '2026-01-04 16:00:19'),
	(41, 38, 8, 10, 30000.00, 300000.00, '2026-01-04 16:22:51'),
	(42, 39, 9, 10, 15000.00, 150000.00, '2026-01-04 17:15:09'),
	(43, 40, 9, 10, 15000.00, 150000.00, '2026-01-06 14:23:23'),
	(44, 41, 10, 25, 3000.00, 75000.00, '2026-03-19 04:42:21'),
	(45, 42, 10, 5, 3000.00, 15000.00, '2026-03-19 04:45:13'),
	(46, 43, 10, 7, 3000.00, 21000.00, '2026-03-19 04:46:31'),
	(47, 44, 10, 8, 3000.00, 24000.00, '2026-03-19 04:47:26'),
	(48, 45, 10, 1, 3000.00, 3000.00, '2026-03-19 05:50:01'),
	(49, 46, 6, 1, 8000.00, 8000.00, '2026-04-30 02:13:15'),
	(50, 47, 12, 1, 12000.00, 12000.00, '2026-05-03 13:13:31'),
	(51, 48, 12, 1, 12000.00, 12000.00, '2026-05-03 13:25:59'),
	(52, 49, 12, 1, 12000.00, 12000.00, '2026-05-03 13:28:12'),
	(53, 50, 12, 1, 12000.00, 12000.00, '2026-05-03 13:36:41'),
	(54, 51, 12, 1, 12000.00, 12000.00, '2026-05-03 13:40:43');

-- Dumping structure for table grosir_sembako.stock_batches
CREATE TABLE IF NOT EXISTS `stock_batches` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `batch_code` varchar(50) NOT NULL COMMENT 'Kode batch otomatis, e.g. BATCH-20260311-0001',
  `quantity_in` int NOT NULL COMMENT 'Jumlah stok saat masuk',
  `quantity_remaining` int NOT NULL COMMENT 'Sisa stok batch ini (FIFO)',
  `expired_date` date NOT NULL COMMENT 'Tanggal kadaluarsa batch ini',
  `days_until_expired` int DEFAULT NULL COMMENT 'Cache: hari sampai kadaluarsa (dihitung otomatis)',
  `expiry_alert_threshold` int DEFAULT '7' COMMENT 'Berapa hari sebelum expired mulai tampil alert',
  `purchase_price` decimal(15,2) DEFAULT '0.00',
  `description` varchar(255) DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `mutation_id` int DEFAULT NULL COMMENT 'Referensi ke stock_mutations.id',
  `status` enum('active','depleted','expired') DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_expired` (`product_id`,`expired_date`),
  KEY `idx_product_status` (`product_id`,`status`),
  KEY `idx_expired_date` (`expired_date`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Tabel batch stok untuk sistem FIFO berdasarkan expired date';

-- Dumping data for table grosir_sembako.stock_batches: ~3 rows (approximately)
INSERT INTO `stock_batches` (`id`, `product_id`, `batch_code`, `quantity_in`, `quantity_remaining`, `expired_date`, `days_until_expired`, `expiry_alert_threshold`, `purchase_price`, `description`, `user_id`, `mutation_id`, `status`, `created_at`) VALUES
	(1, 6, 'BCH-20260319-0071', 20, 20, '2026-03-21', NULL, 7, 2000.00, NULL, NULL, NULL, 'active', '2026-03-19 11:10:34'),
	(2, 10, 'BCH-20260319-0073', 15, 0, '2026-04-03', NULL, 7, 2000.00, NULL, NULL, NULL, 'depleted', '2026-03-19 11:44:21'),
	(3, 10, 'BCH-20260319-0077', 20, 19, '2026-04-01', NULL, 7, 2000.00, NULL, NULL, NULL, 'active', '2026-03-19 11:59:56');

-- Dumping structure for table grosir_sembako.stock_mutations
CREATE TABLE IF NOT EXISTS `stock_mutations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `type` varchar(20) NOT NULL,
  `quantity` int NOT NULL,
  `stock_after` int DEFAULT '0',
  `description` varchar(255) DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_user` (`user_id`),
  KEY `idx_product_created` (`product_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.stock_mutations: ~37 rows (approximately)
INSERT INTO `stock_mutations` (`id`, `product_id`, `type`, `quantity`, `stock_after`, `description`, `user_id`, `created_at`) VALUES
	(1, 1, 'out', 5, 0, 'Penjualan INV-20231201-0001', 3, '2025-12-24 21:59:49'),
	(2, 2, 'out', 2, 0, 'Penjualan INV-20231201-0001', 3, '2025-12-24 21:59:49'),
	(3, 1, 'in', 50, 0, 'Restock dari supplier', 2, '2025-12-24 21:59:49'),
	(4, 3, 'in', 20, 0, 'Restock dari supplier', 2, '2025-12-24 21:59:49'),
	(5, 2, 'out', 1, 0, 'Penjualan #INV-20251225-8976', NULL, '2025-12-25 07:37:13'),
	(6, 2, 'out', 9, 0, 'Penjualan #INV-20251225-3654', 1, '2025-12-25 07:41:37'),
	(24, 8, 'out', 10, 0, 'Penjualan #INV-20251230-2998', 1, '2025-12-30 12:43:34'),
	(25, 8, 'out', 10, 0, 'Penjualan #INV-20251230-5562', 1, '2025-12-30 18:51:58'),
	(31, 6, 'out', 10, 0, 'Penjualan #INV-20251230-0257', 1, '2025-12-30 19:38:39'),
	(34, 6, 'out', 10, 0, 'Penjualan #INV-20260104-3412', 1, '2026-01-04 19:05:22'),
	(45, 9, 'in', 1, 8, 'TEST - stock.php', 1, '2026-01-04 20:30:43'),
	(46, 9, 'in', 1, 9, 'TEST - stock_mutation.php', 1, '2026-01-04 20:30:43'),
	(47, 9, 'in', 10, 19, 'TEST: Stock masuk', 1, '2026-01-04 20:30:49'),
	(48, 9, 'out', 5, 14, 'TEST: Stock keluar', 1, '2026-01-04 20:30:51'),
	(49, 9, 'in', 1, 15, 'TEST - stock.php', 1, '2026-01-04 20:33:31'),
	(50, 9, 'in', 1, 16, 'TEST - stock_mutation.php', 1, '2026-01-04 20:33:31'),
	(51, 9, 'in', 10, 26, 'TEST: Stock masuk', 1, '2026-01-04 20:33:34'),
	(52, 9, 'out', 5, 21, 'TEST: Stock keluar', 1, '2026-01-04 20:33:36'),
	(53, 8, 'in', 50, 50, 'Penyesuaian stok masuk', 1, '2026-01-04 20:35:03'),
	(54, 8, 'out', 10, 0, 'Penjualan #INV-20260104-1315', 1, '2026-01-04 20:35:57'),
	(55, 9, 'out', 10, 0, 'Penjualan #INV-20260104-6765', 1, '2026-01-04 20:36:48'),
	(56, 9, 'in', 1, 12, 'TEST - stock.php', 1, '2026-01-04 20:43:49'),
	(57, 9, 'in', 1, 13, 'TEST - stock_mutation.php', 1, '2026-01-04 20:43:49'),
	(58, 8, 'in', 10, 50, 'TEST: Stock masuk', 1, '2026-01-04 20:43:55'),
	(59, 8, 'out', 5, 45, 'TEST: Stock keluar', 1, '2026-01-04 20:44:02'),
	(60, 8, 'out', 10, 35, 'Penyesuaian stok keluar', 1, '2026-01-04 22:12:43'),
	(61, 9, 'out', 10, 0, 'Penjualan #INV-20260104-9846', 1, '2026-01-04 22:43:38'),
	(62, 8, 'out', 10, 0, 'Penjualan #INV-20260104-9251', 1, '2026-01-04 23:00:20'),
	(63, 8, 'out', 10, 0, 'Penjualan #INV-20260104-9907', 1, '2026-01-04 23:22:51'),
	(64, 9, 'in', 40, 43, 'Penyesuaian stok masuk', 1, '2026-01-05 00:14:26'),
	(65, 9, 'out', 10, 33, 'Penjualan #INV-20260104-7364', 1, '2026-01-05 00:15:09'),
	(66, 9, 'out', 10, 23, 'Penjualan #INV-20260106-0780', 1, '2026-01-06 21:23:23'),
	(67, 6, 'in', 50, 52, 'stok masuk dari supplaer', 1, '2026-03-11 09:30:54'),
	(68, 6, 'in', 3, 55, 'uji coba', 1, '2026-03-11 10:56:45'),
	(71, 6, 'in', 20, 75, 'stok masuk', 1, '2026-03-19 11:10:34'),
	(72, 10, 'out', 25, 5, 'Penjualan #INV-20260319-6717', 1, '2026-03-19 11:42:21'),
	(73, 10, 'in', 15, 20, 'stok masuk', 1, '2026-03-19 11:44:21'),
	(74, 10, 'out', 5, 15, 'Penjualan #INV-20260319-8563', 1, '2026-03-19 11:45:13'),
	(75, 10, 'out', 7, 8, 'Penjualan #INV-20260319-4697', 1, '2026-03-19 11:46:31'),
	(76, 10, 'out', 8, 0, 'Penjualan #INV-20260319-1027', 1, '2026-03-19 11:47:26'),
	(77, 10, 'in', 20, 20, 'Stok masuk', 1, '2026-03-19 11:59:56'),
	(78, 10, 'out', 1, 19, 'Penjualan #INV-20260319-8924', 1, '2026-03-19 12:50:01'),
	(79, 6, 'out', 1, 74, 'Penjualan #INV-20260430-2510', 1, '2026-04-30 09:13:15'),
	(80, 12, 'out', 1, 29, 'Penjualan #INV-20260503-1400', 1, '2026-05-03 20:13:31'),
	(81, 12, 'out', 1, 28, 'Penjualan #INV-20260503-8092', 1, '2026-05-03 20:25:59'),
	(82, 12, 'out', 1, 27, 'Penjualan #INV-20260503-1885', 1, '2026-05-03 20:28:12'),
	(83, 12, 'out', 1, 26, 'Penjualan #INV-20260503-6312', 1, '2026-05-03 20:36:41'),
	(84, 12, 'out', 1, 25, 'Penjualan #INV-20260503-5816', 1, '2026-05-03 20:40:43');

-- Dumping structure for table grosir_sembako.stock_mutations_backup_20260104
CREATE TABLE IF NOT EXISTS `stock_mutations_backup_20260104` (
  `id` int NOT NULL DEFAULT '0',
  `product_id` int NOT NULL,
  `type` varchar(20) NOT NULL,
  `quantity` int NOT NULL,
  `stock_after` int DEFAULT '0',
  `description` varchar(255) DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.stock_mutations_backup_20260104: ~14 rows (approximately)
INSERT INTO `stock_mutations_backup_20260104` (`id`, `product_id`, `type`, `quantity`, `stock_after`, `description`, `user_id`, `created_at`) VALUES
	(8, 9, 'out', 1, 0, 'Penjualan #INV-20251226-2733', 1, '2025-12-26 19:33:50'),
	(26, 9, 'out', 10, 0, 'Penjualan #INV-20251230-1169', 1, '2025-12-30 19:12:45'),
	(27, 9, 'out', 10, 0, 'Penjualan #INV-20251230-6981', 1, '2025-12-30 19:20:01'),
	(28, 9, 'in', 20, 22, 'stok masuk', 1, '2025-12-30 19:23:40'),
	(29, 9, 'out', 10, 0, 'Penjualan #INV-20251230-6874', 1, '2025-12-30 19:24:13'),
	(30, 9, 'out', 10, 0, 'Penjualan #INV-20251230-6806', 1, '2025-12-30 19:28:13'),
	(32, 9, 'in', 20, 22, 'Penyesuaian stok masuk', 1, '2025-12-30 19:39:13'),
	(33, 9, 'out', 10, 0, 'Penjualan #INV-20251230-9610', 1, '2025-12-30 19:44:58'),
	(35, 9, 'out', 10, 0, 'Penjualan #INV-20260104-7343', 1, '2026-01-04 19:15:06'),
	(36, 9, 'in', 23, 25, 'Penyesuaian stok masuk', 1, '2026-01-04 19:26:10'),
	(37, 9, 'out', 21, 0, 'Penjualan #INV-20260104-7603', 1, '2026-01-04 19:31:55'),
	(38, 9, 'in', 20, 24, 'Penyesuaian stok masuk', 1, '2026-01-04 19:44:19'),
	(39, 9, 'out', 10, 0, 'Penjualan #INV-20260104-2177', 1, '2026-01-04 19:45:02'),
	(40, 9, 'out', 10, 0, 'Penjualan #INV-20260104-3133', 1, '2026-01-04 20:18:58');

-- Dumping structure for table grosir_sembako.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `user_type` varchar(20) NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `idx_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.users: ~3 rows (approximately)
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `user_type`, `is_active`, `created_at`) VALUES
	(1, 'admin', '$2y$10$jRIdp8CX1yk1//lpeiDmBeHV63e9sL/q7iQuVKiWDGoQzz7dqPmwq', 'bapak matondang', 'admin', 1, '2025-12-24 14:59:48'),
	(2, 'inventory', '$2y$10$nJMYa6QKvO7I8SJ9RgDZ1u6KzVfXbLdHjWcPqYrT3N4B5C6D7E8F9G', 'Staff Inventory', 'inventory', 1, '2025-12-24 14:59:48'),
	(3, 'kasir', '$2y$10$nJMYa6QKvO7I8SJ9RgDZ1u6KzVfXbLdHjWcPqYrT3N4B5C6D7E8F9G', 'steven', 'cashier', 0, '2025-12-24 14:59:48'),
	(4, 'partac', '$2y$10$ktAgZCTAN9BaAZxnHjVfyu2CSE4bowDge58IADwO1XNZIZB92Ie7G', 'muhammad reza', 'cashier', 0, '2025-12-25 05:23:15');

-- Dumping structure for view grosir_sembako.v_expiring_batches
-- Creating temporary table to overcome VIEW dependency errors
CREATE TABLE `v_expiring_batches` (
	`id` INT(10) NOT NULL,
	`product_id` INT(10) NOT NULL,
	`product_name` VARCHAR(255) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`barcode` VARCHAR(50) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`category` VARCHAR(100) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`batch_code` VARCHAR(50) NOT NULL COMMENT 'Kode batch otomatis, e.g. BATCH-20260311-0001' COLLATE 'utf8mb4_0900_ai_ci',
	`quantity_in` INT(10) NOT NULL COMMENT 'Jumlah stok saat masuk',
	`quantity_remaining` INT(10) NOT NULL COMMENT 'Sisa stok batch ini (FIFO)',
	`expired_date` DATE NOT NULL COMMENT 'Tanggal kadaluarsa batch ini',
	`days_until_expired` INT(10) NULL,
	`expiry_alert_threshold` INT(10) NULL COMMENT 'Berapa hari sebelum expired mulai tampil alert',
	`purchase_price` DECIMAL(15,2) NULL,
	`description` VARCHAR(255) NULL COLLATE 'utf8mb4_0900_ai_ci',
	`status` ENUM('active','depleted','expired') NULL COLLATE 'utf8mb4_0900_ai_ci',
	`created_at` DATETIME NULL,
	`expiry_status` VARCHAR(13) NOT NULL COLLATE 'utf8mb4_0900_ai_ci'
) ENGINE=MyISAM;

-- Dumping structure for view grosir_sembako.v_expiring_batches
-- Removing temporary table and create final VIEW structure
DROP TABLE IF EXISTS `v_expiring_batches`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `grosir_sembako`.`v_expiring_batches` AS select `sb`.`id` AS `id`,`sb`.`product_id` AS `product_id`,`p`.`name` AS `product_name`,`p`.`barcode` AS `barcode`,`p`.`category` AS `category`,`sb`.`batch_code` AS `batch_code`,`sb`.`quantity_in` AS `quantity_in`,`sb`.`quantity_remaining` AS `quantity_remaining`,`sb`.`expired_date` AS `expired_date`,(to_days(`sb`.`expired_date`) - to_days(curdate())) AS `days_until_expired`,`sb`.`expiry_alert_threshold` AS `expiry_alert_threshold`,`sb`.`purchase_price` AS `purchase_price`,`sb`.`description` AS `description`,`sb`.`status` AS `status`,`sb`.`created_at` AS `created_at`,(case when ((to_days(`sb`.`expired_date`) - to_days(curdate())) < 0) then 'expired' when ((to_days(`sb`.`expired_date`) - to_days(curdate())) = 0) then 'expires_today' when ((to_days(`sb`.`expired_date`) - to_days(curdate())) <= `sb`.`expiry_alert_threshold`) then 'expiring_soon' else 'ok' end) AS `expiry_status` from (`grosir_sembako`.`stock_batches` `sb` join `grosir_sembako`.`products` `p` on((`sb`.`product_id` = `p`.`id`))) where ((`sb`.`status` = 'active') and (`sb`.`quantity_remaining` > 0)) order by `sb`.`expired_date`,`sb`.`id`;

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;

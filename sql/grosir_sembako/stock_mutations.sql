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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.stock_mutations: ~42 rows (approximately)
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
	(78, 10, 'out', 1, 19, 'Penjualan #INV-20260319-8924', 1, '2026-03-19 12:50:01');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;

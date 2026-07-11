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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.sales: ~42 rows (approximately)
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
	(45, 'INV-20260319-8924', '2026-03-19 12:50:01', 'Umum', 'cash', 3000.00, 1, NULL, '2026-03-19 05:50:01');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;

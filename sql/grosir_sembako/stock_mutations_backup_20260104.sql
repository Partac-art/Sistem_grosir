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

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;

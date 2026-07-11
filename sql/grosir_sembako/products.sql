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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table grosir_sembako.products: ~3 rows (approximately)
INSERT INTO `products` (`id`, `barcode`, `name`, `category`, `unit`, `purchase_price`, `selling_price`, `stock`, `min_stock`, `entry_date`, `shelf_life_days`, `expired_date`, `expiry_date`, `created_by`, `created_at`, `updated_at`) VALUES
	(6, '324322353253', 'popok', 'Lainnya', 'pcs', 2000.00, 8000.00, 75, 10, '2026-03-19', 2, '2026-03-21', '2026-03-11', 'admin', '2025-12-24 15:02:31', '2026-03-19 05:11:55'),
	(9, '8992946522192', 'shinzu\'i', 'Lainnya', 'pcs', 10000.00, 15000.00, 23, 10, '2026-03-19', 365, '2027-03-19', '2026-03-11', 'admin', '2025-12-26 12:30:26', '2026-03-19 02:40:13'),
	(10, '57575656', 'Aqua Botol 600ml', 'Minuman', 'pcs', 2000.00, 3000.00, 19, 10, '2026-03-19', 13, '2026-04-01', NULL, 'admin', '2026-03-19 04:41:25', '2026-03-19 05:50:01');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
